<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Uploaded image stored in the database so ephemeral hosts (e.g. Render free tier) never lose uploads. */
class MediaFile extends Model
{
    protected $guarded = [];
}
