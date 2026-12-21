<?php

namespace App\Enums;

enum BonusOperation: string
{
    case Credit = 'credit';
    case Debit = 'debit';
    case ManualCredit = 'manual_credit';
    case ManualDebit = 'manual_debit';
    case Welcome = 'welcome';

    public function label(): string
    {
        return match ($this) {
            self::Credit => 'Начисление',
            self::Debit => 'Списание',
            self::ManualCredit => 'Ручное начисление',
            self::ManualDebit => 'Ручное списание',
            self::Welcome => 'Приветственные баллы',
        };
    }
}
