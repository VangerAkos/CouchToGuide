<?php
 
namespace App\Models;
 
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
 
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;
 
    public const ROLE_USER  = 0;
    public const ROLE_GUIDE = 1;
    public const ROLE_ADMIN = 2;
    
    protected $fillable = [
        'name',
        'email',
        'password',
        'ip_address',
    ];
 
    protected $hidden = [
        'password',
        'remember_token',
        'ip_address',
    ];
 
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'role'              => 'integer',
        ];
    }
}
 