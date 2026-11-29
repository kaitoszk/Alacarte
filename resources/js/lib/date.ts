const WEEKDAYS = ['日', '月', '火', '水', '木', '金', '土'];

/**
 * Y-m-d を「11/26（木）」の形にする。ブラウザのタイムゾーンでずれないよう、文字列から直接組み立てる。
 */
export const formatMonthDayWithWeekday = (date: string): string => {
    const [year, month, day] = date.split('-').map(Number);
    const weekday = WEEKDAYS[new Date(Date.UTC(year, month - 1, day)).getUTCDay()];

    return `${month}/${day}（${weekday}）`;
};

/**
 * ISO 8601 の日時を「たった今」「5分前」「3時間前」「2日前」の形にする。1週間以上前は「11/26」（年が違えば「2025/11/26」）。
 */
export const formatRelativeTime = (iso: string, now: Date = new Date()): string => {
    const date = new Date(iso);
    const minutes = Math.floor((now.getTime() - date.getTime()) / 60_000);

    if (minutes < 1) {
        return 'たった今';
    }
    if (minutes < 60) {
        return `${minutes}分前`;
    }
    if (minutes < 60 * 24) {
        return `${Math.floor(minutes / 60)}時間前`;
    }
    if (minutes < 60 * 24 * 7) {
        return `${Math.floor(minutes / (60 * 24))}日前`;
    }

    const monthDay = `${date.getMonth() + 1}/${date.getDate()}`;

    return date.getFullYear() === now.getFullYear() ? monthDay : `${date.getFullYear()}/${monthDay}`;
};
