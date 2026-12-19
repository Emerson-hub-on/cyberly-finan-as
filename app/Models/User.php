<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'admin' => false,
        'ativo' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'admin' => 'boolean',
            'ativo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Lançamentos bloqueiam a exclusão de contas e categorias, então saem primeiro.
        static::deleting(function (User $user) {
            $arquivos = Comprovante::whereIn('lancamento_id', $user->lancamentos()->withTrashed()->select('id'))->pluck('caminho');

            $user->lancamentos()->withTrashed()->forceDelete();

            Storage::disk('local')->delete($arquivos->all());
        });
    }

    public function relatoriosMensais(): HasMany
    {
        return $this->hasMany(RelatorioMensal::class);
    }

    /** Dono das finanças que este usuário acessa; nulo quando ele próprio é o titular. */
    public function titular(): BelongsTo
    {
        return $this->belongsTo(self::class, 'titular_id');
    }

    /** Acessos criados para as finanças deste titular. */
    public function acessos(): HasMany
    {
        return $this->hasMany(self::class, 'titular_id');
    }

    public function ehTitular(): bool
    {
        return $this->titular_id === null;
    }

    /** Só o primeiro usuário cadastrado recebe esta marca; nenhuma tela a concede. */
    public function ehAdmin(): bool
    {
        return $this->admin;
    }

    /** Todo dado financeiro deve ser lido e gravado a partir deste usuário, nunca direto do logado. */
    public function donoDasFinancas(): User
    {
        return $this->ehTitular() ? $this : $this->titular;
    }

    public function idDasFinancas(): int
    {
        return $this->titular_id ?? $this->id;
    }

    public function contas(): HasMany
    {
        return $this->hasMany(Conta::class);
    }

    public function categorias(): HasMany
    {
        return $this->hasMany(Categoria::class);
    }

    public function lancamentos(): HasMany
    {
        return $this->hasMany(Lancamento::class);
    }
}
