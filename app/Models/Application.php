<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;

class Application extends Model
{
    protected $fillable = [
        'user_id', 'application_no', 'full_name', 'ic_no', 'date_of_birth',
        'gender', 'phone', 'email', 'address', 'district', 'state', 'postcode',
        'marital_status', 'household_count', 'dependents',
        'lokasi', 'status_rumah',
        'n_isteri_suami', 'n_ibu_bapa', 'n_dewasa_tidak_bekerja', 'n_dewasa_bekerja_tanggung',
        'n_ipt', 'n_remaja', 'n_kanak_rendah', 'n_kanak_tadika',
        'n_kanak_tidak_bersekolah', 'n_kanak_bawah_5',
        'occupation', 'monthly_income', 'spouse_income', 'total_household_income',
        'income_source',         'ic_document', 'salary_document', 'supporting_documents',
        'assistance_type', 'assistance_frequency',
        'status', 'admin_remarks', 'user_remarks',
        'submitted_at', 'approved_at', 'rejected_at',
        'salary_reminder_sent_at',
        'reviewed_at', 'reviewed_by',
        'had_kifayah_result', 'kos_sebut_harga_perubatan', 'jumlah_nilai_perubatan', 'bantuan_perubatan',
        'ai_score', 'ai_recommendation',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'salary_reminder_sent_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'dependents' => 'array',
        'borang_data' => 'array',
        'supporting_documents' => 'array',
        'household_count' => 'integer',
        'n_isteri_suami' => 'integer',
        'n_ibu_bapa' => 'integer',
        'n_dewasa_tidak_bekerja' => 'integer',
        'n_dewasa_bekerja_tanggung' => 'integer',
        'n_ipt' => 'integer',
        'n_remaja' => 'integer',
        'n_kanak_rendah' => 'integer',
        'n_kanak_tadika' => 'integer',
        'n_kanak_tidak_bersekolah' => 'integer',
        'n_kanak_bawah_5' => 'integer',
        'monthly_income' => 'decimal:2',
        'spouse_income' => 'decimal:2',
        'total_household_income' => 'decimal:2',
        'had_kifayah_result' => 'decimal:2',
        'kos_sebut_harga_perubatan' => 'decimal:2',
        'jumlah_nilai_perubatan' => 'decimal:2',
        'bantuan_perubatan' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(PortalUser::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    protected static function booted(): void
    {
        static::creating(function (Application $app) {
            if (empty($app->application_no)) {
                $app->application_no = static::generateApplicationNumber();
            }
        });
    }

    public static function generateApplicationNumber(?int $year = null): string
    {
        $year ??= (int) date('Y');
        $prefix = 'APP-'.$year.'-';

        $max = static::query()
            ->where('application_no', 'like', $prefix.'%')
            ->pluck('application_no')
            ->reduce(function (int $carry, string $number) use ($prefix): int {
                $suffix = substr($number, strlen($prefix));

                return ctype_digit($suffix) ? max($carry, (int) $suffix) : $carry;
            }, 0);

        return $prefix.str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create an application, retrying with a freshly generated number if a
     * concurrent request claims the same sequence value.
     */
    public static function createWithNextNumber(array $attributes, int $maxAttempts = 5): self
    {
        unset($attributes['application_no']);

        for ($attempt = 1; ; $attempt++) {
            try {
                return static::query()->create($attributes);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= $maxAttempts || ! str_contains($e->getMessage(), 'application_no')) {
                    throw $e;
                }
            }
        }
    }
}
