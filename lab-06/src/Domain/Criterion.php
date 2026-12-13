<?php
declare(strict_types=1);

namespace App\Domain;

enum Criterion: string
{
    case Financial = 'financial';
    case Market = 'market';
    case Team = 'team';
    case Innovation = 'innovation';
    case Competitiveness = 'competitiveness';
    case Scalability = 'scalability';
    case Risk = 'risk';

    public function label(): string
    {
        return match ($this) {
            self::Financial => 'Финансовая устойчивость',
            self::Market => 'Рыночный потенциал',
            self::Team => 'Компетентность команды',
            self::Innovation => 'Технологическая инновационность',
            self::Competitiveness => 'Конкурентоспособность',
            self::Scalability => 'Масштабируемость',
            self::Risk => 'Риски проекта',
        };
    }

    public function defaultWeight(): float
    {
        return match ($this) {
            self::Financial => 0.25,
            self::Market => 0.20,
            self::Team => 0.15,
            self::Innovation => 0.15,
            self::Competitiveness => 0.10,
            self::Scalability => 0.10,
            self::Risk => 0.05,
        };
    }

    public function isInverse(): bool
    {
        return $this === self::Risk;
    }
}
