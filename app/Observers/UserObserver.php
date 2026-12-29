<?php

namespace App\Observers;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class UserObserver
{
    /**
     * Handle the user "created" event.
     *
     * @return void
     */
    public function created(User $user)
    {
        //
        Cache::forget('parent_list'.$user->school_id);
        Cache::forget('standardLink'.$user->school_id);
        $standardLinkId = $user->studentAcademicLatest?->standardLink_id;
        if ($standardLinkId) {
            Cache::forget('class_students_'.$standardLinkId);
            Cache::forget('class_student_count'.$standardLinkId);
        }
    }

    /**
     * Handle the user "updated" event.
     *
     * @return void
     */
    public function updated(User $user)
    {
        //
        Cache::forget('parent_list'.$user->school_id);
        Cache::forget('standardLink'.$user->school_id);
        $standardLinkId = $user->studentAcademicLatest?->standardLink_id;
        if ($standardLinkId) {
            Cache::forget('class_students_'.$standardLinkId);
            Cache::forget('class_student_count'.$standardLinkId);
        }
    }

    /**
     * Handle the user "deleted" event.
     *
     * @return void
     */
    public function deleted(User $user)
    {
        //
    }

    /**
     * Handle the user "restored" event.
     *
     * @return void
     */
    public function restored(User $user)
    {
        //
    }

    /**
     * Handle the standard link "force deleted" event.
     *
     * @return void
     */
    public function forceDeleted(User $user)
    {
        //
    }
}
