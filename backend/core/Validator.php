<?php
declare(strict_types=1);

namespace Hey\Core;

final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function __construct(
        private array $data
    ) {}

    public static function make(array $data): self
    {
        return new self($data);
    }

    /**
     * @param array<string, string> $rules e.g. ['mobile' => 'required|mobile']
     */
    public function validate(array $rules): self
    {
        foreach ($rules as $field => $ruleStr) {
            $rulesList = explode('|', $ruleStr);
            $value = $this->data[$field] ?? null;
            $required = in_array('required', $rulesList, true);

            if (!$required && ($value === null || $value === '')) {
                continue;
            }

            foreach ($rulesList as $rule) {
                if ($rule === 'required') {
                    if ($value === null || $value === '') {
                        $this->errors[$field] = "فیلد {$field} الزامی است";
                        break;
                    }
                    continue;
                }

                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (is_string($value) && mb_strlen($value) < $min) {
                        $this->errors[$field] = "حداقل طول {$field} برابر {$min} است";
                    } elseif (is_numeric($value) && (float) $value < $min) {
                        $this->errors[$field] = "حداقل مقدار {$field} برابر {$min} است";
                    }
                    continue;
                }

                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (is_string($value) && mb_strlen($value) > $max) {
                        $this->errors[$field] = "حداکثر طول {$field} برابر {$max} است";
                    } elseif (is_numeric($value) && (float) $value > $max) {
                        $this->errors[$field] = "حداکثر مقدار {$field} برابر {$max} است";
                    }
                    continue;
                }

                if ($rule === 'mobile') {
                    $m = preg_replace('/\D+/', '', (string) $value);
                    if (!preg_match('/^09\d{9}$/', (string) $m)) {
                        $this->errors[$field] = 'شماره موبایل معتبر نیست (مثال: 09123456789)';
                    } else {
                        $this->data[$field] = $m;
                    }
                    continue;
                }

                if ($rule === 'email' && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field] = 'ایمیل معتبر نیست';
                    continue;
                }

                if ($rule === 'integer' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->errors[$field] = "{$field} باید عدد صحیح باشد";
                    continue;
                }

                if ($rule === 'numeric' && !is_numeric($value)) {
                    $this->errors[$field] = "{$field} باید عددی باشد";
                    continue;
                }

                if (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));
                    if (!in_array((string) $value, $allowed, true)) {
                        $this->errors[$field] = "مقدار {$field} مجاز نیست";
                    }
                    continue;
                }

                if ($rule === 'password') {
                    $p = (string) $value;
                    if (strlen($p) < 6) {
                        $this->errors[$field] = 'رمز عبور حداقل ۶ کاراکتر باشد';
                    }
                    continue;
                }

                if ($rule === 'date') {
                    $d = \DateTime::createFromFormat('Y-m-d H:i:s', (string) $value)
                        ?: \DateTime::createFromFormat('Y-m-d\TH:i:s', (string) $value)
                        ?: \DateTime::createFromFormat('Y-m-d', (string) $value);
                    if (!$d) {
                        $this->errors[$field] = "فرمت تاریخ {$field} نامعتبر است";
                    }
                    continue;
                }
            }
        }

        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        return $this->data;
    }

    public function abortIfFailed(): void
    {
        if ($this->fails()) {
            Response::error('خطای اعتبارسنجی', 422, $this->errors(), 'VALIDATION_ERROR');
        }
    }
}
