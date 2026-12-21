<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support\Authorization;

use RefactorCircus\Keystone\Authorization\Abilities;

/**
 * The abilities Callsheet checks, declared in Keystone's `Abilities` registry
 * so a role store can list and grant them. Using one's own address book needs
 * none: they reach other people's books, in a scope or everywhere.
 */
final class CallsheetAbilities
{
    /**
     * @var array<string, string>
     */
    public const array ABILITIES = [
        'callsheet.contacts.view' => "View other people's contacts in a scope or everywhere.",
        'callsheet.contacts.update' => "Edit other people's contacts, their addresses and contact points.",
        'callsheet.contacts.delete' => "Delete other people's contacts.",
        'callsheet.defaults.manage' => "Set or clear another holder's default addresses.",
        'callsheet.contacts.merge' => "Merge contacts in a shared book the actor doesn't own.",
        'callsheet.privacy.erase' => 'Erase the contacts matching an email or phone number in a book.',
        'callsheet.stats.view' => 'See address book counts and recent changes.',
        'callsheet.audit.view' => "Read Callsheet's whole history in the audit log.",
    ];

    /**
     * @var list<string>
     */
    private const array FOR_MEMBER = ['callsheet.stats.view'];

    public static function define(Abilities $abilities): void
    {
        foreach (self::ABILITIES as $ability => $description) {
            $abilities->define($ability, $description, self::grantTo($ability));
        }
    }

    /**
     * @return list<string>
     */
    public static function grantTo(string $ability): array
    {
        return in_array($ability, self::FOR_MEMBER, true) ? ['admin', 'member'] : ['admin'];
    }
}
