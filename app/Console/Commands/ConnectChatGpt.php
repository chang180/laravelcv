<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Ai\AiException;
use App\Support\Ai\ChatGptAccount;
use Illuminate\Console\Command;

class ConnectChatGpt extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chatgpt:connect {user : 使用者 ID} {--port=1455 : 接收登入結果的本機連接埠}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '在自己的電腦上用 ChatGPT 帳號登入，讓 AI 助理使用 ChatGPT 方案額度';

    /**
     * Execute the console command.
     */
    public function handle(ChatGptAccount $account): int
    {
        if (! ChatGptAccount::isAvailable()) {
            $this->error('OpenAI 只開放在自己電腦上執行的版本使用 ChatGPT 方案額度。');

            return self::FAILURE;
        }

        $user = User::findOrFail($this->argument('user'));
        $port = (int) $this->option('port');
        $server = @stream_socket_server("tcp://127.0.0.1:{$port}");

        if ($server === false) {
            $this->error("連接埠 {$port} 已被占用，請用 --port 指定另一個。");

            return self::FAILURE;
        }

        $attempt = $account->begin("http://127.0.0.1:{$port}/auth/callback");
        $this->line('請在瀏覽器開啟這個網址並登入 ChatGPT（10 分鐘內有效）：');
        $this->newLine();
        $this->line($attempt['url']);

        try {
            $callback = $this->waitForCallback($server);
            $credential = $account->complete($user, $attempt, $callback);
        } catch (AiException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            fclose($server);
        }

        $this->info("已連接，助理會使用 {$credential->model}。");

        return self::SUCCESS;
    }

    /**
     * @param  resource  $server
     * @return array<string, mixed>
     */
    private function waitForCallback($server): array
    {
        $deadline = time() + 600;

        while (($remaining = $deadline - time()) > 0) {
            $connection = @stream_socket_accept($server, $remaining);

            if ($connection === false) {
                break;
            }

            stream_set_timeout($connection, 5);
            $target = explode(' ', (string) fgets($connection))[1] ?? '';
            $isCallback = parse_url($target, PHP_URL_PATH) === '/auth/callback';
            $body = $isCallback ? '<!doctype html><meta charset="utf-8"><title>LaravelCV</title><p>登入結果已收到，可以關閉這個分頁，回到終端機。' : '';
            fwrite($connection, 'HTTP/1.1 '.($isCallback ? '200 OK' : '404 Not Found')."\r\nContent-Type: text/html; charset=utf-8\r\nContent-Length: ".strlen($body)."\r\nConnection: close\r\n\r\n{$body}");
            fclose($connection);

            if ($isCallback) {
                parse_str((string) parse_url($target, PHP_URL_QUERY), $query);

                return $query;
            }
        }

        throw new AiException('等候登入逾時，請重新執行。');
    }
}
