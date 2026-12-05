<?php

namespace App\Domain\Shared\Enums;

enum FacilityCategory: string
{
    case tool = 'tool';
    case furniture = 'furniture';
    case amenity = 'amenity';
    case hygiene = 'hygiene';
}
