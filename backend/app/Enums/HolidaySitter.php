<?php

namespace App\Enums;

/** M6-N03: who looks after the pet (the child picks from a list, never free text). */
enum HolidaySitter: string
{
    case Grandparents = 'grandparents';
    case Neighbour = 'neighbour';
    case Friend = 'friend';
    case PetHotel = 'pet_hotel';
}
