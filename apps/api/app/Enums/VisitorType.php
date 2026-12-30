<?php

namespace App\Enums;

/**
 * What a visitor tells the home page about themselves (the SPA's
 * services/visitor-store.ts). Only ever counted, per day, as an anonymous
 * total (Metrics::VISITOR): never stored against a person, a browser or an
 * address. Mirrors VISITOR_TYPES in packages/shared.
 */
enum VisitorType: string
{
    case Teacher = 'teacher';
    case StudentK2 = 'student-k-2';
    case Student35 = 'student-3-5';
    case Student68 = 'student-6-8';
    case Student912 = 'student-9-12';
    case Parent = 'parent';
    case Browsing = 'browsing';
}
