<?php

/** @var yii\web\View $this */
/** @var app\models\LinkCreateForm $form */
/** @var app\models\Link|null $link */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Url Shortener';
$this->params['meta_description'] = 'Url Shortener';
$this->params['meta_keywords'] = 'yii, yii2, php, framework, web application, high-performance';
?>
<div class="site-index">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <h1 class="h3 mb-1">Сократить ссылку</h1>
            <p class="text-body-secondary mb-4">Вставьте длинный адрес — получите короткий из пяти символов.</p>

            <?php $activeForm = ActiveForm::begin(['id' => 'link-create-form']) ?>
                <?= $activeForm->field($form, 'url')->textInput([
                    'placeholder' => 'https://example.com/очень/длинный/адрес',
                    'autofocus' => true,
                    'autocomplete' => 'off',
                    // Намеренно text, а не url: браузерная валидация отвергала бы
                    // 'example.com' без схемы, которую мы дописываем сами.
                    'type' => 'text',
                ])->label(false) ?>

                <?= Html::submitButton('Сократить', ['class' => 'btn btn-primary']) ?>
            <?php ActiveForm::end() ?>

            <?php if ($link !== null): ?>
                <?php $this->registerJs(<<<'JS'
                    document.getElementById('copy-btn').addEventListener('click', function () {
                        const btn = this;
                        const input = document.getElementById('short-url');
                        input.select();

                        // navigator.clipboard доступен только в secure context
                        // (https или localhost); иначе просто оставляем текст выделенным.
                        if (!navigator.clipboard) {
                            return;
                        }

                        navigator.clipboard.writeText(input.value).then(function () {
                            btn.textContent = 'Скопировано';
                            setTimeout(function () { btn.textContent = 'Копировать'; }, 1500);
                        });
                    });
                JS) ?>

                <div class="card mt-4">
                    <div class="card-body">
                        <div class="text-body-secondary small">Токен</div>
                        <div class="fs-3 font-monospace mb-3"><?= Html::encode($link->token) ?></div>

                        <div class="text-body-secondary small mb-1">Короткая ссылка</div>
                        <div class="input-group mb-3">
                            <input type="text" id="short-url" class="form-control font-monospace"
                                   aria-label="Короткая ссылка"
                                   value="<?= Html::encode($link->shortUrl) ?>" readonly>
                            <button class="btn btn-outline-secondary" type="button" id="copy-btn">Копировать</button>
                        </div>

                        <div class="text-body-secondary small text-break">
                            Ведёт на <?= Html::a(Html::encode($link->original_url), $link->original_url, [
                                'target' => '_blank',
                                'rel' => 'nofollow noopener noreferrer',
                            ]) ?>
                        </div>
                    </div>
                </div>
            <?php endif ?>

        </div>
    </div>
</div>
