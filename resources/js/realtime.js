import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const sections = {
    notes: 'AI 記憶已更新',
    career: '履歷或作品集已更新，重新整理就能看到',
    'link-read': '讀了你傳出去的履歷連結',
    'interview-started': '對方開始提問了',
};

/** Tell the open page when an agent saves something or a recruiter shows up, without polling. */
export function listen({ channel, key, host, port, scheme }) {
    const echo = new Echo({
        broadcaster: 'reverb',
        Pusher,
        key,
        wsHost: host,
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });
    let pending = new Map();
    let timer;

    // An agent often saves several things in a row: refresh and notify once.
    const announce = () => {
        window.Livewire.dispatch('career-changed');
        pending.forEach((agent, section) => window.Flux.toast({ heading: agent, text: sections[section], variant: 'success' }));
        pending = new Map();
    };

    echo.private(channel).listen('.career.changed', ({ section, agent }) => {
        if (!(section in sections)) return;
        pending.set(section, agent);
        clearTimeout(timer);
        timer = setTimeout(announce, 600);
    });

    // Whatever was sent while the computer slept is lost, so catch up after reconnecting.
    let wasConnected = false;
    echo.connector.pusher.connection.bind('connected', () => {
        if (wasConnected) window.Livewire.dispatch('career-changed');
        wasConnected = true;
    });
}
