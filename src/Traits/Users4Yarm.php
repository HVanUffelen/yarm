<?php

namespace Yarm\Yarm\Traits;

use Illuminate\Support\Facades\Cache;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Group_user;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\Models\User_role;
use Yarm\Yarm\Models\Option;
use Yarm\Yarm\Models\Ref;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;
use Illuminate\Database\Eloquent\Relations\HasMany;

//should be present for the bookshelf package
use Yarm\Bookshelf\Models\Shelf_book;

/**
 * Add this trait to your User model so
 * that you can retrieve the comments for a user.
 */
trait Users4Yarm
{
    //helpers

    public function preselectedGroup(){
        return $this->groupsPivot->filter(fn ($g) => ($g->pivot->preselected ?? false) === 'true')->values()->first();
    }

    public function groupsEnabled()
    {
        return $this->groupsPivot
            ->where('enabled','true')
            ->values() ?? collect();
    }

    public function shelfBooksCount(): int
    {
        return $this->shelfBooksCount->count();
    }

    public function language(): int
    {
        return (int) ($this->options?->language ?? 0);
    }

    public function showDups(): int
    {
        return (int) ($this->options?->show_dups ?? 0);
    }

    public function hasRole(string $role): bool
    {
        return $this->roles->first()?->role === $role;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('Admin');
    }

    public function isWebsite(): bool
    {
        return $this->hasRole('Website');
    }

    //helpers

    public function filesInShelf()
    {
        return $this->belongsToMany(Shelf_book::class, 'user_id');
    }

    public function references()
    {
        return $this->hasMany(Ref::class);
    }

    public function groupsPivot()
    {
        return $this->belongsToMany(Group::class, 'group_user')->withTimestamps()->withPivot('preselected');
    }

    //Todo use first always groupsPivot and change name function at least to groups
    public function groups()
    {
        //return Option::where('user_id', '=', $this->id)->pluck('user_groups');
        return Group_user::where('user_id', '=', $this->id)->pluck('group_id');
    }

    public function groupsWithNames()
    {
        $groupsWithNames[''] = '';
        $names = $this->groupsEnabled()->pluck('name');
        foreach ($names as $name) {
            $groupsWithNames[strtolower($name)] = strtoupper($name);
        }
        asort($groupsWithNames);
        return $groupsWithNames;
    }

    public function maxElasticsearch()
    {
        $options = Option::where('user_id', '=', $this->id)->first();
        $maxElastic = $options['max_elastic'];
        return $maxElastic;
    }

    public function sortItems()
    {
        $options = Option::where('user_id', '=', $this->id)->first();
        $sortorder = explode(',', $options['sortorder']);
        return $sortorder;
    }

    public function shelfBooks(): HasMany
    {
        return $this->hasMany(Shelf_book::class, 'user_id');
    }

    public function booksInShelfQuery()
    {
        $query = $this->shelfBooks();

        // nutzt bereits geladene Rollen – KEINE Extra-Query
        if ($this->roles->first()?->role === 'Website') {
            $query->where('session_id', session()->getId());
        }

        return $query;
    }

    public function booksInShelf()
    {
        //ToDo use role to check to
        if ($this->roles->first()?->role == 'Website') {
            return Shelf_book::where('user_id', '=', $this->id)
                ->where('session_id', '=', session::getId());
        } else
            return Shelf_book::where('user_id', '=', $this->id);

    }

    public function booksInShelfdistinctRefIds()
    {
        return Shelf_book::where('user_id', '=', $this->id)->groupBy('ref_id');
    }

    public function booksInShelfdistinctRefIds4WebsiteUsers($session)
    {
        return Shelf_book::where('user_id', '=', $this->id)
            ->where('session_id', '=', $session)
            ->groupBy('ref_id');
    }

    public function roles()
    {
        return $this->belongsToMany(Roles4user::class, 'roles4user_user')->withTimestamps();
    }

    public function options()
    {
        return $this->hasOne(Option::class);
    }

    public function autocomplete()
    {
        return $this->options()->pluck('show_auto_completion')[0];
    }

    public function hasAccess(array $permissions)
    {
        foreach ($this->roles as $role) {
            if ($role->hasAccess($permissions)) {
                return true;
            }
        }
        return false;
    }
}
