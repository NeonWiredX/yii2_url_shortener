<?php

declare(strict_types=1);

namespace app\models;

use RuntimeException;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\db\IntegrityException;
use yii\helpers\Url;

/**
 * @property int $id
 * @property string $token
 * @property string $original_url
 * @property int $created_at
 *
 * @property-read string $shortUrl
 */
class Link extends ActiveRecord
{
    public const TOKEN_LENGTH = 5;

    /** Сколько раз пробуем сгенерировать токен, если словили коллизию. */
    private const TOKEN_ATTEMPTS = 5;

    public static function tableName(): string
    {
        return '{{%link}}';
    }

    public function behaviors(): array
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'updatedAtAttribute' => false,
            ],
        ];
    }

    public function rules(): array
    {
        return [
            [['original_url'], 'trim'],
            [['original_url'], 'required'],
            [
                ['original_url'],
                'url',
                // Пользователь пишет 'example.com' — дописываем схему за него.
                'defaultScheme' => 'https',
                // Отсекает javascript:, data:, file: и прочее.
                'validSchemes' => ['http', 'https'],
                // Домены на кириллице и т.п.; требует ext-intl
                'enableIDN' => true,
            ],
            [['original_url'], 'string', 'max' => 2048],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'original_url' => 'Ссылка',
            'token' => 'Токен',
        ];
    }

    public static function findByToken(string $token): ?self
    {
        return static::findOne(['token' => $token]);
    }

    /**
     * Сохраняет ссылку, подбирая свободный токен.
     *
     * Уникальность держится индексом в БД, а не валидатором `unique`: валидатор
     * добавил бы SELECT на каждую вставку и всё равно не закрыл бы гонку между
     * проверкой и вставкой. Здесь единственный арбитр — уникальный индекс,
     * а коллизия ловится как IntegrityException и приводит к новой попытке.
     *
     * @return bool false, если не прошла валидация (ошибки в getErrors())
     * @throws RuntimeException если за TOKEN_ATTEMPTS попыток не нашлось свободного токена
     * @throws \yii\db\Exception при прочих ошибках БД
     * @throws \yii\base\Exception если CSPRNG недоступен
     */
    public function saveWithUniqueToken(): bool
    {
        for ($attempt = 1; $attempt <= self::TOKEN_ATTEMPTS; $attempt++) {
            $this->token = self::generateToken();

            try {
                if ($this->save()) {
                    return true;
                }

                // Не прошла валидация самой ссылки — повторять бессмысленно.
                return false;
            } catch (IntegrityException) {
                // Токен занят, пробуем следующий.
            }
        }

        throw new RuntimeException(
            sprintf('Не удалось подобрать свободный токен за %d попыток.', self::TOKEN_ATTEMPTS)
        );
    }

    /**
     * generateRandomString() = base64url(random_bytes($n)), обрезанный до $n символов.
     * Алфавит base64url — ровно [A-Za-z0-9_-] из ТЗ. Padding '=' Yii не срезает,
     * но он и не попадает в результат: N байт дают ceil(4N/3) значащих символов,
     * а берём мы первые N, что всегда меньше. По той же причине последний символ
     * набран полноценными случайными битами и не смещён.
     *
     * @throws \yii\base\Exception если CSPRNG недоступен
     */
    public static function generateToken(): string
    {
        return Yii::$app->security->generateRandomString(self::TOKEN_LENGTH);
    }

    public function getShortUrl(): string
    {
        return Url::to(['site/route-link', 'token' => $this->token], true);
    }
}
