<?php
// ============================================================
//  FICHIER  : config/infos.php
//  PROJET   : Bambey Sérère TV
//
//  ✅ C'EST ICI QUE TU CHANGES TOUTES TES INFORMATIONS
//
//  Après avoir modifié ce fichier, tout le site
//  se met à jour automatiquement.
//
//  ⚠️  Ce fichier est dans .gitignore → ne va pas sur GitHub
// ============================================================


// ------------------------------------------------------------
//  IDENTITÉ DE LA CHAÎNE
// ------------------------------------------------------------
define('SITE_NOM',      'Bambey Sérère TV');
define('SITE_SLOGAN',   'La voix de notre culture');
define('SITE_DESC',     'Bambey Sérère TV est la chaîne culturelle dédiée à la communauté Sérère de Bambey et du Sénégal. Vidéos, actualités et événements au cœur de notre patrimoine.');
define('SITE_URL',      'https://ton-site.com');   // ← Mets ton vrai domaine ici


// ------------------------------------------------------------
//  CONTACT
// ------------------------------------------------------------
define('CONTACT_TEL',         '+221 77 123 45 67');     // ← Ton vrai numéro
define('CONTACT_TEL_LIEN',    '+221771234567');          // ← Même numéro sans espaces
define('CONTACT_EMAIL',       'contact@bambeyserere.tv'); // ← Ton vrai email
define('CONTACT_ADRESSE_1',   'Bambey, Région de Diourbel'); // ← Ta ville
define('CONTACT_ADRESSE_2',   'Sénégal');
define('CONTACT_HORAIRES',    'Lun – Sam : 08h00 – 20h00'); // ← Tes horaires


// ------------------------------------------------------------
//  RÉSEAUX SOCIAUX
//  Mets le lien complet ou laisse # si tu n'as pas le compte
// ------------------------------------------------------------
define('RS_FACEBOOK',   '#');   // ← Ex: https://facebook.com/bambeyserere
define('RS_YOUTUBE',    '#');   // ← Ex: https://youtube.com/@bambeyserere
define('RS_TWITTER',    '#');   // ← Ex: https://twitter.com/bambeyserere
define('RS_INSTAGRAM',  '#');   // ← Ex: https://instagram.com/bambeyserere
define('RS_TIKTOK',     '#');   // ← Ex: https://tiktok.com/@bambeyserere


// ------------------------------------------------------------
//  BANDEAU DÉFILANT (ticker en haut du site)
//  Mets tes vraies actualités du moment
// ------------------------------------------------------------
define('TICKER_TEXTE',
    '🎭 Festival de la Culture Sérère — Bambey 2024 &nbsp;•&nbsp; ' .
    '📺 Retrouvez nos reportages tous les jours &nbsp;•&nbsp; ' .
    '🎵 Nuit des Griots : 20 Décembre à la Mairie de Bambey &nbsp;•&nbsp; ' .
    '🌍 Bambey Sérère TV — La voix de notre culture'
);


// ------------------------------------------------------------
//  SEO (référencement Google)
// ------------------------------------------------------------
define('META_DESC_ACCUEIL',
    'Bambey Sérère TV — La chaîne culturelle de la communauté Sérère. ' .
    'Vidéos, actualités et événements de Bambey et du Sénégal.'
);
