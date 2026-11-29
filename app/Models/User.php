<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $primaryKey = 'id_user';

    protected $fillable = [
        'name', 'email', 'password',
        'role', 'nip', 'nisn', 'jabatan', 'foto', 'is_active',
    ];

    public function getIdAttribute()
    {
        return $this->attributes[$this->getKeyName()] ?? $this->attributes['id_user'] ?? $this->attributes['id'] ?? null;
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active'         => 'boolean',
    ];

    // Scopes
    public function scopeGuru($query)   { return $query->where('role', 'guru'); }
    public function scopeAdmin($query)  { return $query->where('role', 'admin'); }
    public function scopeMurid($query)  { return $query->where('role', 'murid'); }

    public function isAdmin() { return $this->role === 'admin'; }
    public function isGuru()  { return $this->role === 'guru'; }
    public function isMurid() { return $this->role === 'murid'; }

    // Relasi
    public function evaluasi()    { return $this->hasMany(Evaluasi::class, 'guru_id'); }
    public function uploadNilai() { return $this->hasMany(UploadNilai::class, 'guru_id'); }
    public function nilai()       { return $this->hasMany(Nilai::class, 'guru_id'); }
    public function arsip()       { return $this->hasMany(Arsip::class, 'diarsip_oleh'); }
}
