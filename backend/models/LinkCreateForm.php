<?php

namespace app\models;

use RuntimeException;
use yii\base\Model;

//Добавлено чтобы валидировать по политикам вводные данные,
//условно исключить заблокированные ресурсы
class LinkCreateForm extends Model
{
    /**
     * Намеренно без типа: load() присваивает значение напрямую, и на подделанном
     * запросе вида LinkCreateForm[url][]=x типизированное свойство дало бы TypeError.
     *
     * @var string|null
     */
    public $url;


    public function rules(): array
    {
        return [
            ['url', 'trim'],
            ['url', 'required', 'message' => 'Введите ссылку.'],
            [
                'url',
                'url',
                // 'example.com' без схемы — дописываем https:// за пользователя.
                'defaultScheme' => 'https',
                // Отсекает javascript:, data:, file: — иначе редирект превратился бы в XSS.
                'validSchemes' => ['http', 'https'],
                // Домены на кириллице и прочий IDN; требует ext-intl.
                'enableIDN' => true,
                'message' => 'Не похоже на ссылку.',
            ],
            // После 'url', чтобы длину мерить у нормализованного значения: валидатор
            // мог дописать схему, и она тоже должна влезть в колонку.
            ['url', 'string', 'max' => 2048, 'tooLong' => 'Ссылка длиннее 2048 символов.'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'url' => 'Ссылка',
        ];
    }

    /**
     * @return Link|null null, если ввод не прошёл валидацию — ошибки в getErrors()
     * @throws RuntimeException если не удалось подобрать свободный токен
     * @throws \yii\db\Exception при ошибках БД
     * @throws \yii\base\Exception если CSPRNG недоступен
     */
    public function createLink(): ?Link
    {
        if (!$this->validate()) {
            return null;
        }

        $link = new Link(['original_url' => $this->url]);

        if (!$link->saveWithUniqueToken()) {
            // Страховка на случай, если правила модели строже правил формы.
            $this->addErrors(['url' => $link->getErrors('original_url')]);

            return null;
        }

        return $link;
    }
}
