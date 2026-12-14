<?php /** @var int $code  @var string $message  @var \app\utils\LangDispenser $lang */ ?>
<h1 class="page__titre"><?= (int) $code ?></h1>
<p><?php $this->e($message) ?></p>
<p><a href="/"><?php $this->e($lang->get('commun.retour_accueil')) ?></a></p>
