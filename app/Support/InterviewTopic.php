<?php

namespace App\Support;

/**
 * Questions nearly every interview asks. The required ones must be prepared before interviewers can use the résumé.
 */
enum InterviewTopic: string
{
    case Introduction = 'introduction';
    case Achievement = 'achievement';
    case Challenge = 'challenge';
    case Motivation = 'motivation';
    case Terms = 'terms';
    case Strength = 'strength';
    case Weakness = 'weakness';
    case Teamwork = 'teamwork';
    case Direction = 'direction';

    /**
     * @return list<self>
     */
    public static function required(): array
    {
        return array_values(array_filter(self::cases(), fn (self $topic): bool => $topic->isRequired()));
    }

    public function isRequired(): bool
    {
        return in_array($this, [self::Introduction, self::Achievement, self::Challenge, self::Motivation, self::Terms], true);
    }

    public function question(): string
    {
        return match ($this) {
            self::Introduction => '請簡單介紹你自己。',
            self::Achievement => '最能代表你的工作成果是什麼？你負責哪一段？',
            self::Challenge => '遇過最棘手的問題是什麼？怎麼解決的？',
            self::Motivation => '為什麼想換工作？',
            self::Terms => '期望待遇多少？什麼時候可以到職？',
            self::Strength => '和其他人選相比，你的優勢是什麼？',
            self::Weakness => '你還有哪些不足？打算怎麼補？',
            self::Teamwork => '和同事意見不同時，你怎麼處理？',
            self::Direction => '接下來幾年想往哪個方向發展？',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Introduction => '三件事就夠：現在做什麼、過去哪些經驗有關、想找什麼樣的工作。',
            self::Achievement => '講清楚原本的狀況、你親手做的部分，以及結果。有數字最好，沒有就寫看得到的改變。',
            self::Challenge => '選一件真的發生過的事，寫出你怎麼找到原因、為什麼選那個做法。',
            self::Motivation => '說想要什麼，比說不滿什麼好。不批評現在的公司。',
            self::Terms => 'AI 會照你寫的說。不想先講數字，就用「當面再談」。',
            self::Strength => '挑一兩項，各配一個履歷上找得到的例子。',
            self::Weakness => '寫真的、而且正在改善的事，不要寫「太追求完美」。',
            self::Teamwork => '用一次實際經過說明，包含最後怎麼決定。',
            self::Direction => '和這次想找的工作連得起來就好，不必規劃得太遠。',
        };
    }

    /**
     * Starting points to rewrite. Every 【…】 has to be replaced before the answer can be saved.
     *
     * @return array<string, string>
     */
    public function templates(): array
    {
        return match ($this) {
            self::Introduction => [
                '同領域發展' => "我目前在【公司】擔任【職務】，主要負責【工作內容】。\n\n在這之前做過【相關經驗】，所以對【熟悉的領域】特別熟。最常被交付的是【別人會找你處理的事】。\n\n接下來想找【工作類型】，繼續發揮【最想用上的能力】。",
                '轉換跑道' => "我原本從事【之前的行業】，【年份】年開始轉做【現在的領域】，到現在【幾年】年。\n\n之前的工作讓我學會【可以沿用的能力】，現在用在【實際例子】。\n\n轉換之後，主要做過【代表工作】。接下來想找【工作類型】。",
            ],
            self::Achievement => [
                '團隊專案' => "最有代表性的是【專案名稱】。當時的狀況是【原本的問題】。\n\n團隊有【幾】個人，我負責【自己做的部分】。過程中我決定【關鍵做法】，因為【理由】。\n\n完成之後，【具體結果或數字】。",
                '獨力完成' => "【專案名稱】由我一個人完成，從【起點，例如需求訪談】到【終點，例如上線維護】，花了【多久】。\n\n最難取捨的是【兩個選項】，我選了【做法】，因為【理由】。\n\n目前【使用狀況或結果】。",
            ],
            self::Challenge => [
                '線上出問題' => "有一次【系統或流程】突然【異常狀況】，影響到【誰、什麼事】。\n\n我先【止血的做法】，再從【紀錄、資料或重現方式】查出原因是【真正的原因】。\n\n最後【修正方式】，並加上【預防措施】，之後【結果】。",
                '條件不足' => "【專案或任務】的時間只有【多久】，而且【缺少的資源或資訊】。\n\n我先確認哪些非做不可，把【延後的部分】和【相關的人】講好，再集中處理【最重要的部分】。\n\n結果【完成的程度】。如果再來一次，我會【會改變的做法】。",
            ],
            self::Motivation => [
                '想往前一步' => "在目前的工作裡，我完成了【階段成果】，也學到【收穫】。\n\n接下來想多做【想投入的方向】，但目前的職務以【現在的重心】為主，能投入的機會有限，所以開始看外面的機會。",
                '環境改變' => "因為【客觀原因，例如組織調整、搬家、合約到期】，所以開始找新的工作。\n\n這次最看重【條件一】和【條件二】，希望能做得長久。",
            ],
            self::Terms => [
                '說明範圍' => "期望月薪【下限】到【上限】元，會依職務內容和整體福利討論。\n\n錄取後大約【幾】週可以到職，因為【交接或其他原因】。\n\n另外在意【工作地點、遠端或其他條件】。",
                '當面再談' => "待遇希望依職務內容和整體福利，當面討論。\n\n錄取後大約【幾】週可以到職。",
                '依公司制度' => "待遇希望不低於目前的水準，其他依公司制度討論。\n\n錄取後大約【幾】週可以到職。",
            ],
            self::Strength => [
                '能力加例子' => "第一是【優勢】。例如在【公司或專案】，我【做了什麼】，結果【成果】。\n\n第二是【優勢】。【實際例子】。",
            ],
            self::Weakness => [
                '正在補強' => "我在【領域或能力】的經驗還不多，之前在【情境】因此【受到的影響】。\n\n現在的做法是【學習或改善方式】，目前已經能【進展】。",
            ],
            self::Teamwork => [
                '一次經過' => "做【專案】的時候，【對方的角色】希望【對方的想法】，我認為【自己的想法】。\n\n我先問清楚對方在意的是【真正的考量】，再用【資料、試作或其他方式】比較兩種做法。\n\n最後決定【結果】，之後合作【後續】。",
            ],
            self::Direction => [
                '接下來的重點' => "短期想把【能力或領域】做得更深，所以希望參與【工作類型】。\n\n再往後想【長期方向】。目前已經在做的準備是【正在做的事】。",
            ],
        };
    }
}
