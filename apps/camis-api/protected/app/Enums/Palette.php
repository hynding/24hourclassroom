<?php

namespace App\Enums;

/**
 * Each palette is also a "look": the palette plus the typeset and grade band
 * it was designed for. Mirrors LOOKS in @24hc/shared (TaxonomyMirrorTest).
 */
enum Palette: string
{
    case Noon = 'noon';
    case Evening = 'evening';
    case Slate = 'slate';
    case Afternoon = 'afternoon';
    case Crayon = 'crayon';
    case NightSky = 'night-sky';
    case FieldTrip = 'field-trip';
    case CoralReef = 'coral-reef';
    case GraphPaper = 'graph-paper';
    case Arcade = 'arcade';
    case StudyHall = 'study-hall';

    public function label(): string
    {
        return match ($this) {
            self::Crayon => 'Crayon Box',
            default => ucwords(str_replace('-', ' ', $this->value)),
        };
    }

    /** The grade band the look is suggested for: k-2, 3-5, 6-8 or 9-12. */
    public function band(): string
    {
        return match ($this) {
            self::Crayon, self::NightSky => 'k-2',
            self::FieldTrip, self::CoralReef => '3-5',
            self::GraphPaper, self::Arcade => '6-8',
            self::Noon, self::Evening, self::Slate, self::Afternoon, self::StudyHall => '9-12',
        };
    }

    /** The typeset the look pairs with. */
    public function typeset(): Typeset
    {
        return match ($this) {
            self::Crayon, self::NightSky => Typeset::Storybook,
            self::FieldTrip, self::CoralReef => Typeset::Adventure,
            self::GraphPaper, self::Arcade => Typeset::Studio,
            self::Slate, self::Afternoon => Typeset::Modern,
            self::Noon, self::Evening, self::StudyHall => Typeset::Editorial,
        };
    }
}
