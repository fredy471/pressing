<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Support\Facades\Http;

#[Fillable(['name', 'email', 'phone', 'domicile', 'password', 'created_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Send the password reset notification through Brevo API.
     */
    public function sendPasswordResetNotification($token): void
    {
        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $this->getEmailForPasswordReset(),
        ]);

        $htmlContent = '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: auto;">
            <h2>Réinitialisation de votre mot de passe Presso</h2>

            <p>Vous avez demandé la réinitialisation de votre mot de passe.</p>

            <p>
                <a href="' . e($resetUrl) . '"
                   style="background-color: #c24a2c; color: white; padding: 12px 20px;
                          text-decoration: none; border-radius: 5px;">
                    Réinitialiser mon mot de passe
                </a>
            </p>

            <p>Ce lien expirera selon la durée configurée dans Laravel.</p>

            <p>Si vous n’avez pas demandé cette réinitialisation, ignorez cet email.</p>

            <p>L’équipe Presso</p>
        </div>
    ';

        Http::withHeaders([
            'api-key' => config('services.brevo.api_key'),
            'accept' => 'application/json',
        ])->post('https://api.brevo.com/v3/smtp/email', [
            'sender' => [
                'name' => config('mail.from.name'),
                'email' => config('mail.from.address'),
            ],
            'to' => [
                [
                    'email' => $this->getEmailForPasswordReset(),
                    'name' => $this->name,
                ],
            ],
            'subject' => 'Réinitialisation de votre mot de passe Presso',
            'htmlContent' => $htmlContent,
            'textContent' => "Pour réinitialiser votre mot de passe Presso, ouvrez ce lien : {$resetUrl}",
        ])->throw();
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function assignedOrders()
    {
        return $this->hasMany(Order::class, 'agent_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function createdUsers()
    {
        return $this->hasMany(User::class, 'created_by');
    }
}
