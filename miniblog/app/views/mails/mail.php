<?php
/**
 * Gabarit commun des mails envoyés par miniblog.
 * Appel : $mailService->rendre('mails/mail', [ ... ])
 *
 * Clés :
 *   titre        titre affiché en haut du mail             obligatoire
 *   paragraphes  liste de phrases, une par paragraphe       obligatoire
 *   bouton       ['texte' => ..., 'url' => ...] ou absent   facultatif
 *   note         petit texte gris sous le bouton            facultatif
 *
 * Styles en ligne et mise en page en tableaux : les clients mail (Gmail, Outlook)
 * ignorent les feuilles CSS externes et une partie des <style>.
 * Couleurs reprises de public/assets/css/theme/clair.css.
 * Tout ce qui est affiché passe par e().
 *
 * @var string  $titre
 * @var array   $paragraphes
 * @var ?array  $bouton
 * @var ?string $note
 */
$bouton ??= null;
$note ??= null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php $this->e($titre) ?></title>
</head>
<body style="margin:0; padding:0; background-color:#FAF7F2;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#FAF7F2;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                       style="max-width:560px; background-color:#FFFFFF; border:1px solid #E3DED7; border-radius:4px;">
                    <tr>
                        <td style="padding:24px 32px; border-bottom:1px solid #E3DED7;
                                   font-family:Georgia, serif; font-size:22px; color:#1A1A1A;">
                            miniblog
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px; font-family:Arial, Helvetica, sans-serif;
                                   font-size:16px; line-height:1.6; color:#1A1A1A;">
                            <h1 style="margin:0 0 16px; font-family:Georgia, serif; font-size:24px;
                                       font-weight:normal; color:#1A1A1A;">
                                <?php $this->e($titre) ?>
                            </h1>

                            <?php foreach ($paragraphes as $paragraphe): ?>
                                <p style="margin:0 0 16px;"><?php $this->e($paragraphe) ?></p>
                            <?php endforeach ?>

                            <?php if ($bouton): ?>
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0;">
                                    <tr>
                                        <td style="background-color:#B89B5E; border-radius:4px;">
                                            <a href="<?php $this->e($bouton['url']) ?>"
                                               style="display:inline-block; padding:12px 24px; font-family:Arial, Helvetica, sans-serif;
                                                      font-size:16px; color:#FFFFFF; text-decoration:none;">
                                                <?php $this->e($bouton['texte']) ?>
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                                <!-- lien en clair si le bouton ne s'affiche pas -->
                                <p style="margin:0 0 16px; font-size:13px; color:#8A8178; word-break:break-all;">
                                    Si le bouton ne fonctionne pas, copiez ce lien :<br>
                                    <a href="<?php $this->e($bouton['url']) ?>" style="color:#B89B5E;"><?php $this->e($bouton['url']) ?></a>
                                </p>
                            <?php endif ?>

                            <?php if ($note): ?>
                                <p style="margin:0; font-size:13px; color:#8A8178;"><?php $this->e($note) ?></p>
                            <?php endif ?>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 32px; border-top:1px solid #E3DED7; font-family:Arial, Helvetica, sans-serif;
                                   font-size:12px; color:#8A8178;">
                            Mail automatique, merci de ne pas y répondre.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
