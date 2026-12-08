<?php
session_start();require_once dirname(__DIR__, 2).'/app/models/database.php';require_once dirname(__DIR__, 2).'/app/models/saspay.php';
$ref=(string)($_GET['ref']??'');if($ref===''||!hash_equals((string)($_SESSION['pending_activation_ref']??''),$ref)){http_response_code(403);exit('Cette session d’inscription n’est plus valide. Recommencez votre inscription.');}
$q=db()->prepare('SELECT p.*,u.role,u.name,u.email,u.contact FROM paiements_inscription p JOIN utilisateurs u ON u.id=p.user_id WHERE p.transaction_id=?');$q->execute([$ref]);$payment=$q->fetch();if(!$payment){http_response_code(404);exit('Inscription introuvable.');}
$error='';
if($payment['payment_status']==='pending') {
    try {
        $checkoutUrl=trim((string)($payment['provider_checkout_url']??''));
        if($checkoutUrl==='') {
            saspayConfig();
            $customerEmail=filter_var((string)($payment['email']??''),FILTER_VALIDATE_EMAIL)
                ? (string)$payment['email']
                : trim((string)getenv('SASPAY_CUSTOMER_EMAIL'));
            if(!filter_var($customerEmail,FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('This account has no email address. Set SASPAY_CUSTOMER_EMAIL in .env to a valid receipt address.');
            }
            $base=rtrim(getenv('APP_BASE_URL')?:(((isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http').'://'.($_SERVER['HTTP_HOST']??'localhost')), '/');
            $result=saspayCreateCheckout([
                'amount'=>number_format((float)$payment['amount'],2,'.',''),
                'currency'=>'XOF',
                'description'=>'Activation compte OShop (vendeur/livreur)',
                'country'=>'CI',
                'customer_email'=>$customerEmail,
                'customer_name'=>(string)$payment['name'],
                'customer_phone'=>filter_var((string)$payment['contact'],FILTER_VALIDATE_EMAIL)?'':(string)$payment['contact'],
                'return_url'=>$base.'/activation-retour.php?ref='.rawurlencode($ref),
                'metadata'=>['activation_ref'=>$ref],
            ]);
            $session=$result['data']??$result;
            $sessionId=trim((string)($session['id']??''));
            $checkoutUrl=trim((string)($session['checkout_url']??''));
            $checkoutHost=strtolower((string)parse_url($checkoutUrl,PHP_URL_HOST));
            if($sessionId===''||$checkoutUrl===''||!in_array($checkoutHost,['pay.saspay.me','sandbox-pay.saspay.me'],true)||parse_url($checkoutUrl,PHP_URL_SCHEME)!=='https') {
                throw new RuntimeException('SasPay did not return a valid checkout URL.');
            }
            $save=db()->prepare('UPDATE paiements_inscription SET provider_session_id=?,provider_checkout_url=? WHERE id=? AND payment_status=\'pending\'');
            $save->execute([$sessionId,$checkoutUrl,$payment['id']]);
        }
        header('Location: '.$checkoutUrl, true, 303);
        exit;
    } catch(Throwable $e) { $error=$e->getMessage(); }
}
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Activation du compte — O’Shop</title><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="css/paiement-inscription.css"></head><body><main class="activation-page"><div class="activation-shell"><header class="activation-head"><a href="index.php">← O’Shop</a><span class="brand"><span class="brand-mark">o<span>’</span></span><span class="brand-name">shop<span class="brand-dot">.</span></span></span></header><section class="activation-panel"><div class="eyebrow"><span></span> ACTIVATION DU COMPTE · <?= $payment['role']==='seller'?'VENDEUR':'LIVREUR' ?></div><h1>Validez votre inscription</h1><p class="activation-copy">Le paiement unique de 1 000 FCFA active votre compte. Le paiement sécurisé vous permettra de choisir Wave, MTN ou Orange Money.</p><label class="fee-label">Montant fixé par O’Shop<input type="text" value="1 000 FCFA" disabled aria-disabled="true"></label><div class="activation-methods"><div class="activation-method"><img src="assets/images/paiement-wave.svg" alt=""><b>Wave</b></div><div class="activation-method"><img src="assets/images/paiement-mtn.svg" alt=""><b>MTN Mobile Money</b></div><div class="activation-method"><img src="assets/images/paiement-orange.svg" alt=""><b>Orange Money</b></div></div><p class="activation-note">Choisissez votre moyen de paiement sur la page securisee SasPay. Le compte sera active apres confirmation.</p><?php if($error): ?><p class="activation-error"><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?></p><a class="primary-link" href="paiement-inscription.php?ref=<?= htmlspecialchars(rawurlencode($ref),ENT_QUOTES,'UTF-8') ?>">Retry payment</a><?php endif; ?><?php if($payment['payment_status']==='paid'): ?><p class="activation-note">Paiement confirme. Votre compte est active.</p><a class="primary-link" href="<?= $payment['role']==='seller'?'vendeur.php':'livreur.php' ?>">Acceder a mon espace</a><?php endif; ?></section></div></main></body></html>
