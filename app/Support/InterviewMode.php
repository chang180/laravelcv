<?php

namespace App\Support;

/**
 * Whether interviewers can question the résumé, through an interview link or while its owner is signed in.
 */
enum InterviewMode: string
{
    case VacancyFirst = 'vacancy-first';
    case Open = 'open';
    case Off = 'off';

    public function label(): string
    {
        return match ($this) {
            self::VacancyFirst => '先了解職缺再提問',
            self::Open => '直接提問',
            self::Off => '關閉',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::VacancyFirst => 'AI 先請對方說明職缺，資訊足夠後才開放提問。',
            self::Open => '對方可以馬上提問，要不要介紹職缺由對方決定。',
            self::Off => '對方只能看資料，不能提問。',
        };
    }
}
