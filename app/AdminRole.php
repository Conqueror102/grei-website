<?php

namespace App;

enum AdminRole: string
{
    case Owner = 'owner';
    case Editor = 'editor';
    case Enquiries = 'enquiries';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner', self::Editor => 'Content editor', self::Enquiries => 'Enquiry staff',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(fn (self $role): array => [$role->value, $role->label()], self::cases()), 1, 0);
    }

    /** @return list<string> */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => ['staff.manage', 'audit.view', 'settings.manage', 'content.edit', 'content.publish', 'media.manage', 'enquiries.view', 'enquiries.assigned', 'enquiries.export'],
            self::Editor => ['content.edit', 'media.manage'],
            self::Enquiries => ['enquiries.assigned'],
        };
    }
}
