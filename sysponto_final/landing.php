<?php
/**
 * landing.php — Landing Page Pública do SysPonto
 * Complexo Escolar A Luz do Mundo
 * Versão 3.1 — Página institucional antes do login
 */
define('SYSPONTO_CONTEXT', 'landing');
define('SYSPONTO_LOADED', true);
require_once __DIR__ . '/config/database.php';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SysPonto — Sistema de Controlo de Presenças e Gestão de Funcionários para o Complexo Escolar A Luz do Mundo">
    <title>SysPonto — Controlo Inteligente de Presenças</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous">

    <style>
    /* ═══════════════════════════════════════════════════════════
       TOKENS DE DESIGN — SysPonto Landing Page
       Azul escuro corporativo + acentos precisos
    ═══════════════════════════════════════════════════════════ */
    :root {
      --navy:       #0a0f1e;
      --navy2:      #0d1528;
      --navy3:      #111d35;
      --navy4:      #172145;
      --panel:      #0f1929;
      --border:     rgba(79,142,247,.15);
      --border2:    rgba(79,142,247,.25);

      --blue:       #4f8ef7;
      --blue2:      #3a7bf0;
      --blue-glow:  rgba(79,142,247,.20);
      --blue-soft:  rgba(79,142,247,.08);

      --teal:       #34d4bf;
      --teal-soft:  rgba(52,212,191,.10);

      --text1:      #eef2ff;
      --text2:      #94a3c8;
      --text3:      #5a6a90;

      --white:      #ffffff;
      --card-bg:    rgba(255,255,255,.03);
      --card-hover: rgba(79,142,247,.06);

      --r-sm:  8px;
      --r-md:  14px;
      --r-lg:  20px;
      --r-xl:  28px;
      --r-2xl: 40px;

      --tr: .22s ease;
      --shadow-card: 0 4px 32px rgba(0,0,0,.35), 0 0 0 1px var(--border);
      --shadow-glow: 0 0 40px rgba(79,142,247,.18);
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    html { scroll-behavior: smooth; }

    body {
      font-family: 'Outfit', system-ui, sans-serif;
      background: var(--navy);
      color: var(--text1);
      line-height: 1.6;
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
    }

    a { color: inherit; text-decoration: none; }
    button { cursor: pointer; border: none; background: none; font: inherit; }
    img { max-width: 100%; }

    /* ── NAVBAR ──────────────────────────────────────────────── */
    .nav {
      position: fixed; top: 0; left: 0; right: 0;
      z-index: 200;
      padding: 0 5%;
      height: 68px;
      display: flex; align-items: center; justify-content: space-between;
      background: rgba(10,15,30,.85);
      backdrop-filter: blur(16px);
      border-bottom: 1px solid var(--border);
      transition: background var(--tr);
    }

    .nav-brand {
      display: flex; align-items: center; gap: 12px;
    }
    .nav-brand-icon {
      width: 38px; height: 38px;
      border-radius: var(--r-sm);
      background: var(--blue);
      display: flex; align-items: center; justify-content: center;
      font-size: 18px; color: #fff;
      box-shadow: 0 0 16px var(--blue-glow);
    }
    .nav-brand-name {
      display: flex; flex-direction: column; line-height: 1.2;
    }
    .nav-brand-name strong {
      font-size: 17px; font-weight: 700; color: var(--text1);
    }
    .nav-brand-name span {
      font-size: 11px; color: var(--text3); font-weight: 400;
    }

    .nav-actions {
      display: flex; gap: 10px; align-items: center;
    }

    .btn {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 9px 20px;
      border-radius: var(--r-sm);
      font-size: 14px; font-weight: 600;
      transition: all var(--tr);
      white-space: nowrap;
    }
    .btn-ghost {
      color: var(--text2);
      border: 1px solid var(--border);
    }
    .btn-ghost:hover {
      border-color: var(--blue);
      color: var(--blue);
      background: var(--blue-soft);
    }
    .btn-primary {
      background: var(--blue);
      color: #fff;
      box-shadow: 0 4px 16px var(--blue-glow);
    }
    .btn-primary:hover {
      background: var(--blue2);
      transform: translateY(-1px);
      box-shadow: 0 6px 24px var(--blue-glow);
    }
    .btn-outline {
      border: 1px solid var(--blue);
      color: var(--blue);
    }
    .btn-outline:hover {
      background: var(--blue-soft);
    }

    /* ── HERO ────────────────────────────────────────────────── */
    .hero {
      min-height: 100vh;
      padding: 100px 5% 80px;
      display: flex;
      align-items: center;
      position: relative;
      overflow: hidden;
    }

    /* Grid lines background */
    .hero::before {
      content: '';
      position: absolute; inset: 0;
      background-image:
        linear-gradient(rgba(79,142,247,.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(79,142,247,.04) 1px, transparent 1px);
      background-size: 48px 48px;
      pointer-events: none;
    }

    /* Radial glow */
    .hero::after {
      content: '';
      position: absolute;
      top: 0; left: 50%; transform: translateX(-50%);
      width: 800px; height: 600px;
      background: radial-gradient(ellipse at center top, rgba(79,142,247,.12) 0%, transparent 70%);
      pointer-events: none;
    }

    .hero-inner {
      max-width: 1100px; margin: 0 auto;
      display: grid; grid-template-columns: 1fr 1fr;
      gap: 60px; align-items: center;
      position: relative; z-index: 1;
      width: 100%;
    }

    .hero-eyebrow {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 6px 14px;
      border-radius: 100px;
      border: 1px solid var(--border2);
      background: var(--blue-soft);
      color: var(--blue);
      font-size: 12px; font-weight: 600;
      letter-spacing: .04em;
      text-transform: uppercase;
      margin-bottom: 20px;
    }
    .hero-eyebrow i { font-size: 10px; }

    .hero-title {
      font-size: clamp(32px, 4vw, 52px);
      font-weight: 800;
      line-height: 1.15;
      letter-spacing: -.02em;
      margin-bottom: 20px;
      color: var(--text1);
    }
    .hero-title .highlight {
      color: var(--blue);
      position: relative;
    }
    .hero-title .highlight::after {
      content: '';
      position: absolute;
      bottom: -4px; left: 0; right: 0;
      height: 2px;
      background: linear-gradient(90deg, var(--blue), var(--teal));
      border-radius: 2px;
    }

    .hero-desc {
      font-size: 17px; color: var(--text2); font-weight: 400;
      line-height: 1.65;
      margin-bottom: 36px;
      max-width: 480px;
    }

    .hero-ctas {
      display: flex; gap: 12px; flex-wrap: wrap;
    }
    .hero-ctas .btn { font-size: 15px; padding: 12px 26px; }

    .hero-stats {
      display: flex; gap: 28px; margin-top: 48px;
    }
    .stat-item { display: flex; flex-direction: column; gap: 2px; }
    .stat-num {
      font-size: 26px; font-weight: 800; color: var(--text1);
    }
    .stat-lbl {
      font-size: 12px; color: var(--text3); font-weight: 500;
    }
    .stat-sep {
      width: 1px; background: var(--border); align-self: stretch;
    }

    /* Hero visual */
    .hero-visual {
      display: flex; justify-content: center; align-items: center;
    }
    .hero-card-wrap {
      position: relative;
      width: 100%; max-width: 420px;
    }
    .hero-card {
      background: var(--panel);
      border: 1px solid var(--border2);
      border-radius: var(--r-xl);
      padding: 28px;
      box-shadow: var(--shadow-card);
      animation: floatCard 6s ease-in-out infinite;
    }
    @keyframes floatCard {
      0%, 100% { transform: translateY(0); }
      50%       { transform: translateY(-10px); }
    }
    .hero-card-header {
      display: flex; align-items: center; gap: 12px;
      margin-bottom: 24px;
    }
    .hc-icon {
      width: 44px; height: 44px;
      border-radius: 12px;
      background: var(--blue-soft);
      border: 1px solid var(--border2);
      display: flex; align-items: center; justify-content: center;
      color: var(--blue); font-size: 20px;
    }
    .hc-title { font-size: 15px; font-weight: 600; }
    .hc-sub { font-size: 12px; color: var(--text3); }

    .hero-card-rows {
      display: flex; flex-direction: column; gap: 10px;
    }
    .hc-row {
      display: flex; align-items: center; justify-content: space-between;
      padding: 10px 14px;
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: var(--r-sm);
    }
    .hc-row-left { display: flex; align-items: center; gap: 10px; }
    .hc-dot {
      width: 8px; height: 8px; border-radius: 50%;
    }
    .hc-dot.green  { background: #34d47b; box-shadow: 0 0 6px #34d47b; }
    .hc-dot.amber  { background: #f5a623; box-shadow: 0 0 6px #f5a623; }
    .hc-dot.blue   { background: var(--blue); box-shadow: 0 0 6px var(--blue); }
    .hc-name { font-size: 13px; font-weight: 500; }
    .hc-time { font-size: 11px; color: var(--text3); }
    .hc-badge {
      font-size: 10px; font-weight: 600;
      padding: 3px 8px; border-radius: 100px;
    }
    .hc-badge.present { background: rgba(52,212,123,.15); color: #34d47b; }
    .hc-badge.late    { background: rgba(245,166,35,.15); color: #f5a623; }
    .hc-badge.pending { background: var(--blue-soft); color: var(--blue); }

    .hero-card-footer {
      margin-top: 18px;
      padding-top: 16px;
      border-top: 1px solid var(--border);
      display: flex; justify-content: space-between; align-items: center;
    }
    .hcf-label { font-size: 12px; color: var(--text3); }
    .hcf-bar-wrap {
      flex: 1; margin: 0 12px;
      height: 6px; background: var(--card-bg);
      border-radius: 3px; overflow: hidden;
    }
    .hcf-bar {
      height: 100%; width: 78%;
      background: linear-gradient(90deg, var(--blue), var(--teal));
      border-radius: 3px;
    }
    .hcf-pct { font-size: 12px; font-weight: 700; color: var(--blue); }

    /* Floating badges */
    .float-badge {
      position: absolute;
      padding: 8px 14px;
      border-radius: var(--r-sm);
      background: var(--navy3);
      border: 1px solid var(--border2);
      font-size: 12px; font-weight: 600;
      display: flex; align-items: center; gap: 8px;
      box-shadow: var(--shadow-card);
      white-space: nowrap;
    }
    .float-badge.top-left {
      top: -20px; left: -30px;
      animation: floatBadge 7s ease-in-out infinite;
    }
    .float-badge.bottom-right {
      bottom: -20px; right: -20px;
      animation: floatBadge 8s ease-in-out infinite reverse;
    }
    @keyframes floatBadge {
      0%, 100% { transform: translateY(0); }
      50%       { transform: translateY(-8px); }
    }
    .float-badge i { color: var(--blue); }

    /* ── SECTION LAYOUT ──────────────────────────────────────── */
    section { padding: 96px 5%; }
    .section-inner { max-width: 1100px; margin: 0 auto; }

    .section-eyebrow {
      display: inline-flex; align-items: center; gap: 8px;
      font-size: 12px; font-weight: 600; color: var(--blue);
      letter-spacing: .08em; text-transform: uppercase;
      margin-bottom: 14px;
    }
    .section-eyebrow::before {
      content: '';
      display: inline-block; width: 24px; height: 2px;
      background: var(--blue);
      border-radius: 1px;
    }
    .section-title {
      font-size: clamp(26px, 3vw, 38px);
      font-weight: 800; letter-spacing: -.02em;
      color: var(--text1);
      margin-bottom: 14px;
    }
    .section-desc {
      font-size: 16px; color: var(--text2);
      max-width: 560px; line-height: 1.65;
      margin-bottom: 56px;
    }
    .section-center { text-align: center; }
    .section-center .section-desc { margin-left: auto; margin-right: auto; }

    /* ── DIVIDER ─────────────────────────────────────────────── */
    .divider {
      max-width: 1100px; margin: 0 auto;
      height: 1px;
      background: linear-gradient(90deg, transparent, var(--border), transparent);
    }

    /* ── FUNCIONALIDADES ─────────────────────────────────────── */
    .features-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
    }

    .feat-card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: var(--r-lg);
      padding: 28px 24px;
      transition: all var(--tr);
      position: relative;
      overflow: hidden;
    }
    .feat-card::before {
      content: '';
      position: absolute; inset: 0;
      background: linear-gradient(135deg, var(--blue-soft) 0%, transparent 60%);
      opacity: 0;
      transition: opacity var(--tr);
    }
    .feat-card:hover {
      border-color: var(--border2);
      transform: translateY(-3px);
      box-shadow: var(--shadow-glow);
    }
    .feat-card:hover::before { opacity: 1; }

    .feat-icon {
      width: 50px; height: 50px;
      border-radius: var(--r-md);
      background: var(--blue-soft);
      border: 1px solid var(--border2);
      display: flex; align-items: center; justify-content: center;
      color: var(--blue);
      font-size: 22px;
      margin-bottom: 18px;
      position: relative; z-index: 1;
      transition: all var(--tr);
    }
    .feat-card:hover .feat-icon {
      background: var(--blue);
      color: #fff;
      box-shadow: 0 4px 20px var(--blue-glow);
    }
    .feat-title {
      font-size: 16px; font-weight: 700;
      margin-bottom: 8px; position: relative; z-index: 1;
    }
    .feat-desc {
      font-size: 13px; color: var(--text2);
      line-height: 1.6; position: relative; z-index: 1;
    }

    /* ── COMO FUNCIONA ───────────────────────────────────────── */
    .how-section { background: var(--navy2); }

    .steps-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 0;
      position: relative;
    }
    .steps-grid::before {
      content: '';
      position: absolute;
      top: 36px; left: 10%; right: 10%;
      height: 1px;
      background: linear-gradient(90deg,
        transparent, var(--border), var(--border2), var(--border), transparent
      );
    }

    .step-item {
      display: flex; flex-direction: column; align-items: center;
      text-align: center; padding: 0 16px;
      position: relative; z-index: 1;
    }
    .step-num {
      width: 72px; height: 72px;
      border-radius: 50%;
      border: 2px solid var(--border2);
      background: var(--navy2);
      display: flex; align-items: center; justify-content: center;
      font-size: 18px; font-weight: 800;
      color: var(--blue);
      margin-bottom: 20px;
      position: relative;
      transition: all var(--tr);
    }
    .step-item:hover .step-num {
      background: var(--blue);
      color: #fff;
      border-color: var(--blue);
      box-shadow: 0 0 24px var(--blue-glow);
    }
    .step-icon {
      position: absolute;
      bottom: -6px; right: -6px;
      width: 26px; height: 26px;
      border-radius: 50%;
      background: var(--navy3);
      border: 2px solid var(--blue);
      display: flex; align-items: center; justify-content: center;
      font-size: 11px; color: var(--blue);
    }
    .step-title {
      font-size: 15px; font-weight: 700;
      margin-bottom: 8px; color: var(--text1);
    }
    .step-desc {
      font-size: 13px; color: var(--text2); line-height: 1.6;
    }

    /* ── SOBRE ───────────────────────────────────────────────── */
    .about-grid {
      display: grid; grid-template-columns: 1fr 1fr;
      gap: 48px; align-items: start;
    }
    .about-text p {
      font-size: 15px; color: var(--text2);
      line-height: 1.75; margin-bottom: 16px;
    }
    .about-text p:last-child { margin-bottom: 0; }

    .team-title {
      font-size: 16px; font-weight: 700;
      margin-bottom: 20px; color: var(--text1);
      display: flex; align-items: center; gap: 10px;
    }
    .team-title::after {
      content: ''; flex: 1; height: 1px; background: var(--border);
    }
    .team-grid {
      display: grid; grid-template-columns: 1fr 1fr; gap: 12px;
    }
    .team-card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: var(--r-md);
      padding: 16px;
      display: flex; align-items: center; gap: 12px;
      transition: all var(--tr);
    }
    .team-card:hover {
      border-color: var(--border2);
      background: var(--card-hover);
    }
    .team-avatar {
      width: 42px; height: 42px; border-radius: 50%;
      background: var(--blue-soft);
      border: 2px solid var(--border2);
      display: flex; align-items: center; justify-content: center;
      font-size: 15px; font-weight: 700; color: var(--blue);
      flex-shrink: 0;
    }
    .team-info { min-width: 0; }
    .team-name { font-size: 13px; font-weight: 600; }
    .team-role { font-size: 11px; color: var(--text3); margin-top: 1px; }

    /* ── TECNOLOGIAS ─────────────────────────────────────────── */
    .tech-section { background: var(--navy2); }

    .tech-grid {
      display: flex; justify-content: center; flex-wrap: wrap;
      gap: 16px;
    }
    .tech-pill {
      display: flex; align-items: center; gap: 10px;
      padding: 12px 20px;
      border: 1px solid var(--border);
      border-radius: var(--r-sm);
      background: var(--card-bg);
      transition: all var(--tr);
      cursor: default;
    }
    .tech-pill:hover {
      border-color: var(--border2);
      background: var(--card-hover);
      transform: translateY(-2px);
    }
    .tech-pill-icon {
      width: 32px; height: 32px;
      border-radius: 6px;
      display: flex; align-items: center; justify-content: center;
      font-size: 16px; font-weight: 800;
    }
    .tech-php  { background: rgba(119,123,180,.15); color: #777bb4; }
    .tech-mysql{ background: rgba(0,136,206,.15); color: #0088ce; }
    .tech-html { background: rgba(228,77,38,.15); color: #e44d26; }
    .tech-css  { background: rgba(38,77,228,.15); color: #264de4; }
    .tech-js   { background: rgba(247,223,30,.12); color: #f7df1e; }
    .tech-name { font-size: 14px; font-weight: 600; }
    .tech-desc { font-size: 11px; color: var(--text3); }

    /* ── CTA FINAL ───────────────────────────────────────────── */
    .cta-section {
      background: linear-gradient(135deg, var(--navy4) 0%, var(--navy2) 100%);
      position: relative; overflow: hidden;
    }
    .cta-section::before {
      content: '';
      position: absolute; inset: 0;
      background:
        radial-gradient(ellipse at 20% 50%, rgba(79,142,247,.10) 0%, transparent 60%),
        radial-gradient(ellipse at 80% 50%, rgba(52,212,191,.06) 0%, transparent 60%);
      pointer-events: none;
    }
    .cta-inner {
      max-width: 700px; margin: 0 auto;
      text-align: center; position: relative; z-index: 1;
    }
    .cta-inner .section-title { margin-bottom: 16px; }
    .cta-inner p {
      font-size: 16px; color: var(--text2); margin-bottom: 36px;
    }
    .cta-btns {
      display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;
    }
    .cta-btns .btn { font-size: 15px; padding: 13px 28px; border-radius: var(--r-md); }

    /* ── FOOTER ──────────────────────────────────────────────── */
    footer {
      background: var(--navy2);
      border-top: 1px solid var(--border);
      padding: 36px 5%;
    }
    .footer-inner {
      max-width: 1100px; margin: 0 auto;
      display: flex; align-items: center; justify-content: space-between;
      flex-wrap: wrap; gap: 20px;
    }
    .footer-brand { display: flex; align-items: center; gap: 12px; }
    .footer-brand-icon {
      width: 34px; height: 34px; border-radius: 8px;
      background: var(--blue-soft); border: 1px solid var(--border2);
      display: flex; align-items: center; justify-content: center;
      color: var(--blue); font-size: 15px;
    }
    .footer-brand-info strong { display: block; font-size: 14px; font-weight: 700; }
    .footer-brand-info span { font-size: 11px; color: var(--text3); }

    .footer-meta {
      text-align: center;
    }
    .footer-meta p { font-size: 12px; color: var(--text3); line-height: 1.8; }
    .footer-meta a { color: var(--blue); transition: color var(--tr); }
    .footer-meta a:hover { color: var(--teal); }

    .footer-team {
      text-align: right;
    }
    .footer-team p { font-size: 12px; color: var(--text3); line-height: 1.8; }
    .footer-team strong { color: var(--text2); }

    /* ── SCROLL REVEAL ───────────────────────────────────────── */
    .reveal {
      opacity: 0; transform: translateY(24px);
      transition: opacity .6s ease, transform .6s ease;
    }
    .reveal.visible {
      opacity: 1; transform: translateY(0);
    }
    .reveal-delay-1 { transition-delay: .1s; }
    .reveal-delay-2 { transition-delay: .2s; }
    .reveal-delay-3 { transition-delay: .3s; }
    .reveal-delay-4 { transition-delay: .4s; }

    /* ── RESPONSIVE ──────────────────────────────────────────── */
    @media (max-width: 900px) {
      .hero-inner { grid-template-columns: 1fr; gap: 48px; }
      .hero-visual { display: none; }
      .features-grid { grid-template-columns: repeat(2, 1fr); }
      .steps-grid { grid-template-columns: repeat(2, 1fr); gap: 32px; }
      .steps-grid::before { display: none; }
      .about-grid { grid-template-columns: 1fr; gap: 36px; }
    }

    @media (max-width: 600px) {
      section { padding: 64px 5%; }
      .features-grid { grid-template-columns: 1fr; }
      .steps-grid { grid-template-columns: 1fr; }
      .tech-grid { gap: 10px; }
      .hero { padding: 88px 5% 60px; }
      .hero-stats { gap: 20px; }
      .hero-ctas .btn { flex: 1; justify-content: center; }
      .footer-inner { flex-direction: column; text-align: center; }
      .footer-team { text-align: center; }
    }
    </style>
</head>
<body>

<!-- ══ NAVBAR ══════════════════════════════════════════════════ -->
<nav class="nav" id="navbar">
    <div class="nav-brand">
        <div class="nav-brand-icon">
            <i class="fa-solid fa-fingerprint"></i>
        </div>
        <div class="nav-brand-name">
            <strong>SysPonto</strong>
            <span>Complexo Escolar A Luz do Mundo</span>
        </div>
    </div>
    <div class="nav-actions">
        <a href="<?= APP_URL ?>/funcionario/auth/login.php" class="btn btn-ghost">
            <i class="fa-solid fa-user"></i> Funcionário
        </a>
        <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-primary">
            <i class="fa-solid fa-shield-halved"></i> Painel Admin
        </a>
    </div>
</nav>

<!-- ══ HERO ════════════════════════════════════════════════════ -->
<section class="hero" id="home">
    <div class="hero-inner">

        <!-- Lado esquerdo: texto -->
        <div class="hero-content">
            <div class="hero-eyebrow">
                <i class="fa-solid fa-circle"></i>
                Sistema Activo — v<?= APP_VERSION ?>
            </div>
            <h1 class="hero-title">
                Controlo Inteligente de<br>
                <span class="highlight">Presença</span> e Gestão<br>
                de Funcionários
            </h1>
            <p class="hero-desc">
                Registo automático de presenças, dashboards em tempo real e relatórios completos. Tudo o que o <?= e(APP_NAME) ?> precisa numa só plataforma.
            </p>
            <div class="hero-ctas">
                <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-primary">
                    <i class="fa-solid fa-right-to-bracket"></i> Entrar como Admin
                </a>
                <a href="<?= APP_URL ?>/funcionario/auth/login.php" class="btn btn-outline">
                    <i class="fa-solid fa-user-check"></i> Acesso de Funcionário
                </a>
            </div>
            <div class="hero-stats">
                <div class="stat-item">
                    <span class="stat-num">100%</span>
                    <span class="stat-lbl">Offline Capable</span>
                </div>
                <div class="stat-sep"></div>
                <div class="stat-item">
                    <span class="stat-num">PHP</span>
                    <span class="stat-lbl">Puro, sem frameworks</span>
                </div>
                <div class="stat-sep"></div>
                <div class="stat-item">
                    <span class="stat-num">XAMPP</span>
                    <span class="stat-lbl">KSWEB · Termux</span>
                </div>
            </div>
        </div>

        <!-- Lado direito: card visual -->
        <div class="hero-visual">
            <div class="hero-card-wrap">

                <div class="float-badge top-left">
                    <i class="fa-solid fa-check-circle"></i>
                    Presença registada — 07:24
                </div>

                <div class="hero-card">
                    <div class="hero-card-header">
                        <div class="hc-icon">
                            <i class="fa-solid fa-fingerprint"></i>
                        </div>
                        <div>
                            <div class="hc-title">Presenças de Hoje</div>
                            <div class="hc-sub"><?= date('d/m/Y') ?> — Em tempo real</div>
                        </div>
                    </div>
                    <div class="hero-card-rows">
                        <div class="hc-row">
                            <div class="hc-row-left">
                                <div class="hc-dot green"></div>
                                <div>
                                    <div class="hc-name">Ana Sofia Marta</div>
                                    <div class="hc-time">Entrada: 07:15</div>
                                </div>
                            </div>
                            <span class="hc-badge present">Presente</span>
                        </div>
                        <div class="hc-row">
                            <div class="hc-row-left">
                                <div class="hc-dot amber"></div>
                                <div>
                                    <div class="hc-name">Carlos Neto</div>
                                    <div class="hc-time">Entrada: 08:02</div>
                                </div>
                            </div>
                            <span class="hc-badge late">Atrasado</span>
                        </div>
                        <div class="hc-row">
                            <div class="hc-row-left">
                                <div class="hc-dot blue"></div>
                                <div>
                                    <div class="hc-name">Marta Yengo</div>
                                    <div class="hc-time">A aguardar entrada</div>
                                </div>
                            </div>
                            <span class="hc-badge pending">Pendente</span>
                        </div>
                    </div>
                    <div class="hero-card-footer">
                        <span class="hcf-label">Taxa presença</span>
                        <div class="hcf-bar-wrap"><div class="hcf-bar"></div></div>
                        <span class="hcf-pct">78%</span>
                    </div>
                </div>

                <div class="float-badge bottom-right">
                    <i class="fa-solid fa-chart-line"></i>
                    3 relatórios gerados hoje
                </div>

            </div>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══ FUNCIONALIDADES ══════════════════════════════════════════ -->
<section id="funcionalidades">
    <div class="section-inner">
        <div class="section-center">
            <div class="section-eyebrow">Funcionalidades</div>
            <h2 class="section-title">Tudo o que precisa, num só sistema</h2>
            <p class="section-desc">
                Ferramentas profissionais para gerir a sua equipa com eficiência, rigor e simplicidade.
            </p>
        </div>
        <div class="features-grid">
            <div class="feat-card reveal">
                <div class="feat-icon"><i class="fa-solid fa-users"></i></div>
                <div class="feat-title">Gestão de Funcionários</div>
                <div class="feat-desc">Cadastro completo com dados pessoais, BI, departamento, cargo, turno e foto. Soft-delete e auditoria de alterações.</div>
            </div>
            <div class="feat-card reveal reveal-delay-1">
                <div class="feat-icon"><i class="fa-solid fa-calendar-check"></i></div>
                <div class="feat-title">Controlo de Presenças</div>
                <div class="feat-desc">Registo diário automático com detecção de atraso, saída antecipada e ausência. Histórico completo por funcionário.</div>
            </div>
            <div class="feat-card reveal reveal-delay-2">
                <div class="feat-icon"><i class="fa-solid fa-clock"></i></div>
                <div class="feat-title">Registo de Ponto</div>
                <div class="feat-desc">Funcionários registam entrada e saída directamente no seu dashboard. Cálculo automático de horas trabalhadas.</div>
            </div>
            <div class="feat-card reveal">
                <div class="feat-icon"><i class="fa-solid fa-chart-bar"></i></div>
                <div class="feat-title">Relatórios Automáticos</div>
                <div class="feat-desc">Relatórios mensais, por departamento e por funcionário. Exportação em PDF. Análise de taxa de presença.</div>
            </div>
            <div class="feat-card reveal reveal-delay-1">
                <div class="feat-icon"><i class="fa-solid fa-gauge-high"></i></div>
                <div class="feat-title">Dashboard Administrativo</div>
                <div class="feat-desc">Painel completo com KPIs em tempo real, feed de actividades, notificações e gestão de utilizadores admin.</div>
            </div>
            <div class="feat-card reveal reveal-delay-2">
                <div class="feat-icon"><i class="fa-solid fa-list-check"></i></div>
                <div class="feat-title">Histórico de Registos</div>
                <div class="feat-desc">Log completo de todas as acções do sistema. Auditoria de login, edições e operações críticas com rastreabilidade total.</div>
            </div>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══ COMO FUNCIONA ════════════════════════════════════════════ -->
<section class="how-section" id="como-funciona">
    <div class="section-inner">
        <div class="section-center">
            <div class="section-eyebrow">Fluxo de Trabalho</div>
            <h2 class="section-title">Como funciona o SysPonto</h2>
            <p class="section-desc">
                Um processo simples em quatro passos para gerir presenças com eficiência.
            </p>
        </div>
        <div class="steps-grid">
            <div class="step-item reveal">
                <div class="step-num">
                    1
                    <div class="step-icon"><i class="fa-solid fa-user-plus"></i></div>
                </div>
                <div class="step-title">Cadastrar Funcionários</div>
                <div class="step-desc">O admin regista cada funcionário com os dados completos, departamento, cargo e turno de trabalho.</div>
            </div>
            <div class="step-item reveal reveal-delay-1">
                <div class="step-num">
                    2
                    <div class="step-icon"><i class="fa-solid fa-fingerprint"></i></div>
                </div>
                <div class="step-title">Registar Presenças</div>
                <div class="step-desc">Cada funcionário accede ao seu dashboard pessoal e regista a entrada e saída diariamente.</div>
            </div>
            <div class="step-item reveal reveal-delay-2">
                <div class="step-num">
                    3
                    <div class="step-icon"><i class="fa-solid fa-file-chart-column"></i></div>
                </div>
                <div class="step-title">Gerar Relatórios</div>
                <div class="step-desc">O sistema processa automaticamente os dados e gera relatórios detalhados por período, departamento ou funcionário.</div>
            </div>
            <div class="step-item reveal reveal-delay-3">
                <div class="step-num">
                    4
                    <div class="step-icon"><i class="fa-solid fa-chart-line"></i></div>
                </div>
                <div class="step-title">Acompanhar Resultados</div>
                <div class="step-desc">O admin acompanha tudo no dashboard em tempo real — KPIs, faltas, atrasos e actividade geral da equipa.</div>
            </div>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══ SOBRE O PROJECTO ════════════════════════════════════════ -->
<section id="sobre">
    <div class="section-inner">
        <div class="section-eyebrow">Sobre o Projecto</div>
        <div class="about-grid">
            <div class="about-text reveal">
                <h2 class="section-title">Sobre o SysPonto</h2>
                <p>
                    O <strong>SysPonto</strong> é um sistema desenvolvido para facilitar o controlo de presença, gestão de funcionários e geração de relatórios administrativos de forma simples, eficiente e moderna.
                </p>
                <p>
                    Desenvolvido especificamente para o <strong>Complexo Escolar A Luz do Mundo</strong>, o sistema foi construído com tecnologias web padrão — PHP, MySQL, HTML, CSS e JavaScript — garantindo compatibilidade total com ambientes XAMPP, KSWEB e Termux, sem dependência de frameworks externos.
                </p>
                <p>
                    A arquitectura separa claramente o painel administrativo do dashboard do funcionário, com sessões independentes, controlo de permissões por perfil, CSRF em todas as operações e auditoria completa de acções.
                </p>
            </div>
            <div class="reveal reveal-delay-1">
                <div class="team-title">
                    <i class="fa-solid fa-people-group" style="color:var(--blue)"></i>
                    Equipa de Desenvolvimento
                </div>
                <div class="team-grid">
                    <div class="team-card">
                        <div class="team-avatar">MS</div>
                        <div class="team-info">
                            <div class="team-name">Malanda Serafim</div>
                            <div class="team-role">Lead Developer</div>
                        </div>
                    </div>
                    <div class="team-card">
                        <div class="team-avatar">MN</div>
                        <div class="team-info">
                            <div class="team-name">Marcelino Neto</div>
                            <div class="team-role">Backend Developer</div>
                        </div>
                    </div>
                    <div class="team-card">
                        <div class="team-avatar">YM</div>
                        <div class="team-info">
                            <div class="team-name">Yamba Marta</div>
                            <div class="team-role">Frontend Developer</div>
                        </div>
                    </div>
                    <div class="team-card">
                        <div class="team-avatar">MY</div>
                        <div class="team-info">
                            <div class="team-name">Maravilha Yengo</div>
                            <div class="team-role">UI/UX & QA</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══ TECNOLOGIAS ══════════════════════════════════════════════ -->
<section class="tech-section" id="tecnologias">
    <div class="section-inner">
        <div class="section-center">
            <div class="section-eyebrow">Stack Tecnológico</div>
            <h2 class="section-title">Tecnologias utilizadas</h2>
            <p class="section-desc">Construído com tecnologias sólidas e acessíveis em qualquer ambiente de desenvolvimento.</p>
        </div>
        <div class="tech-grid">
            <div class="tech-pill reveal">
                <div class="tech-pill-icon tech-php">PHP</div>
                <div>
                    <div class="tech-name">PHP 8+</div>
                    <div class="tech-desc">Backend & APIs REST</div>
                </div>
            </div>
            <div class="tech-pill reveal reveal-delay-1">
                <div class="tech-pill-icon tech-mysql">
                    <i class="fa-solid fa-database"></i>
                </div>
                <div>
                    <div class="tech-name">MySQL</div>
                    <div class="tech-desc">Base de dados relacional</div>
                </div>
            </div>
            <div class="tech-pill reveal reveal-delay-2">
                <div class="tech-pill-icon tech-html">5</div>
                <div>
                    <div class="tech-name">HTML5</div>
                    <div class="tech-desc">Estrutura & semântica</div>
                </div>
            </div>
            <div class="tech-pill reveal reveal-delay-3">
                <div class="tech-pill-icon tech-css">3</div>
                <div>
                    <div class="tech-name">CSS3</div>
                    <div class="tech-desc">Estilos & responsividade</div>
                </div>
            </div>
            <div class="tech-pill reveal reveal-delay-4">
                <div class="tech-pill-icon tech-js">JS</div>
                <div>
                    <div class="tech-name">JavaScript</div>
                    <div class="tech-desc">Interactividade & AJAX</div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══ CTA FINAL ════════════════════════════════════════════════ -->
<section class="cta-section">
    <div class="cta-inner reveal">
        <div class="section-eyebrow" style="justify-content:center">Pronto para começar?</div>
        <h2 class="section-title">Acesse o sistema agora</h2>
        <p>Escolha o seu perfil de acesso e entre directamente no SysPonto.</p>
        <div class="cta-btns">
            <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-primary">
                <i class="fa-solid fa-shield-halved"></i> Painel Administrativo
            </a>
            <a href="<?= APP_URL ?>/funcionario/auth/login.php" class="btn btn-ghost">
                <i class="fa-solid fa-user-clock"></i> Dashboard de Funcionário
            </a>
        </div>
    </div>
</section>

<!-- ══ FOOTER ═══════════════════════════════════════════════════ -->
<footer>
    <div class="footer-inner">
        <div class="footer-brand">
            <div class="footer-brand-icon">
                <i class="fa-solid fa-fingerprint"></i>
            </div>
            <div class="footer-brand-info">
                <strong>SysPonto</strong>
                <span>v<?= APP_VERSION ?> — Sistema de Gestão de Presenças</span>
            </div>
        </div>
        <div class="footer-meta">
            <p>
                © <?= date('Y') ?> <a href="#"><?= e(APP_NAME) ?></a><br>
                Todos os direitos reservados
            </p>
        </div>
        <div class="footer-team">
            <p>
                Desenvolvido por<br>
                <strong>Malanda · Marcelino · Yamba · Maravilha</strong>
            </p>
        </div>
    </div>
</footer>

<script>
/* Scroll reveal */
(function () {
    const els = document.querySelectorAll('.reveal');
    const obs = new IntersectionObserver((entries) => {
        entries.forEach(e => {
            if (e.isIntersecting) {
                e.target.classList.add('visible');
                obs.unobserve(e.target);
            }
        });
    }, { threshold: 0.12 });
    els.forEach(el => obs.observe(el));
})();

/* Navbar scroll effect */
(function () {
    const nav = document.getElementById('navbar');
    window.addEventListener('scroll', () => {
        nav.style.background = window.scrollY > 40
            ? 'rgba(10,15,30,.98)'
            : 'rgba(10,15,30,.85)';
    });
})();
</script>
</body>
</html>
