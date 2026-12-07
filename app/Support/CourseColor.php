<?php

namespace App\Support;

/**
 * Each course gets one of six colours, stable across pages, so the same
 * course looks the same in the credit meter, KRS list and timetable.
 */
class CourseColor
{
    public const COUNT = 6;

    public static function index(?int $matkulId): int
    {
        return $matkulId ? (($matkulId - 1) % self::COUNT) + 1 : 1;
    }

    public static function class(?int $matkulId): string
    {
        return 'course-'.self::index($matkulId);
    }
}
