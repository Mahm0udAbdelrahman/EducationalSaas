<?php

namespace App\Exceptions;

use App\Models\StudyGroup;
use RuntimeException;

class GroupIsFull extends RuntimeException
{
    public static function for(StudyGroup $group): self
    {
        return new self(__('Group :group is full.', ['group' => $group->name]));
    }
}
