<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Translation;

/** Dictionary passes enabled for a transformation. */
enum ETranslationMode: string {
    case Linked = 'linked';
    case Legacy = 'legacy';
    case Both = 'both';
}
