<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * Load a record through the current user's relation so another user's ID
     * returns 404 (indistinguishable from "does not exist"), then apply the
     * policy as a second check.
     *
     * @template T of Model
     *
     * @param  HasMany<T>  $relation
     * @return T
     */
    protected function owned(HasMany $relation, int|string $id, string $ability = 'view'): Model
    {
        if (! ctype_digit((string) $id)) {
            abort(404);
        }
        $model = $relation->findOrFail((int) $id);
        $this->authorize($ability, $model);

        return $model;
    }
}
