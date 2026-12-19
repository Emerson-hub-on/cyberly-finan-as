<?php

namespace App\Models;

use App\Enums\RegraSugestao;
use App\Enums\TipoLancamento;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    use HasFactory;

    protected $table = 'categorias';

    protected $fillable = [
        'parent_id',
        'nome',
        'tipo',
        'cor',
        'icone',
        'regra',
    ];

    public const CORES = [
        'blue' => 'Azul',
        'indigo' => 'Índigo',
        'violet' => 'Violeta',
        'pink' => 'Rosa',
        'rose' => 'Carmim',
        'red' => 'Vermelho',
        'orange' => 'Laranja',
        'amber' => 'Âmbar',
        'emerald' => 'Verde',
        'teal' => 'Verde-água',
        'slate' => 'Cinza',
    ];

    /** Nomes do componente x-icone */
    public const ICONES = [
        'tag' => 'Etiqueta',
        'banknotes' => 'Dinheiro',
        'plus-circle' => 'Mais',
        'briefcase' => 'Trabalho',
        'home' => 'Casa',
        'bolt' => 'Energia',
        'wrench-screwdriver' => 'Manutenção',
        'shopping-cart' => 'Mercado',
        'shopping-bag' => 'Compras',
        'truck' => 'Transporte',
        'heart' => 'Saúde',
        'scissors' => 'Beleza',
        'ticket' => 'Ingresso',
        'globe-americas' => 'Viagem',
        'musical-note' => 'Música',
        'tv' => 'TV',
        'arrow-path' => 'Recorrente',
        'device-phone-mobile' => 'Celular',
        'credit-card' => 'Cartão',
        'academic-cap' => 'Educação',
        'book-open' => 'Livro',
        'gift' => 'Presente',
        'users' => 'Família',
        'building-library' => 'Banco',
    ];

    /** Classes por extenso para o Tailwind encontrá-las (ver content em tailwind.config.js). */
    private const CLASSES_COR = [
        'emerald' => 'bg-emerald-100 text-emerald-700',
        'teal' => 'bg-teal-100 text-teal-700',
        'blue' => 'bg-blue-100 text-blue-700',
        'orange' => 'bg-orange-100 text-orange-700',
        'amber' => 'bg-amber-100 text-amber-700',
        'red' => 'bg-red-100 text-red-700',
        'pink' => 'bg-pink-100 text-pink-700',
        'rose' => 'bg-rose-100 text-rose-700',
        'violet' => 'bg-violet-100 text-violet-700',
        'indigo' => 'bg-indigo-100 text-indigo-700',
        'slate' => 'bg-slate-200 text-slate-700',
    ];

    public function classesCor(): string
    {
        return self::classesDaCor($this->cor);
    }

    public static function classesDaCor(?string $cor): string
    {
        return self::CLASSES_COR[$cor] ?? self::CLASSES_COR['slate'];
    }

    protected function casts(): array
    {
        return [
            'tipo' => TipoLancamento::class,
            'regra' => RegraSugestao::class,
        ];
    }

    /** "Moradia › Luz" para subcategorias. */
    public function nomeCompleto(): string
    {
        return $this->parent_id ? "{$this->categoriaPai->nome} › {$this->nome}" : $this->nome;
    }

    /** Mudar o tipo de uma categoria em uso deixaria gastos em categoria de entrada, e vice-versa. */
    public function tipoTravado(): bool
    {
        return $this->lancamentos()->exists() || $this->subcategorias()->exists();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function categoriaPai(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function subcategorias(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function lancamentos(): HasMany
    {
        return $this->hasMany(Lancamento::class);
    }
}
