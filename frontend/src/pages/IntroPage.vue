<script setup>
import { useRouter } from 'vue-router'
import Icon from '../components/Icon.vue'
import logo from '../assets/logo.png'

const router = useRouter()
const features = [
  { ic:'calendar', t:'Events entdecken', d:'Finde Treffen, Workshops und Aktivitäten, die zu deinen Interessen passen — direkt in deiner Nähe.' },
  { ic:'heart', t:'Menschen matchen', d:'Lerne Leute kennen, die dieselben Hobbys und Leidenschaften teilen wie du.' },
  { ic:'users', t:'Gemeinsam erleben', d:'Aus Online wird Offline: triff dich, schließe Freundschaften und erlebt Dinge zusammen.' }
]
</script>

<template>
  <div class="intro">
    <!-- Topbar -->
    <header class="intro-top">
      <img :src="logo" alt="Vibo" class="intro-logo">
      <button class="btn btn-ghost btn-sm" @click="router.push({ name:'auth' })">Anmelden</button>
    </header>

    <!-- Hero -->
    <section class="hero-sec">
      <div class="hero-glow"></div>
      <span class="badge-pill"><Icon name="sparkles" :size="14" /> Online finden · Offline treffen</span>
      <h1>Triff Menschen, die<br><span>deine Vibe</span> teilen.</h1>
      <p>Vibo verbindet dich mit Leuten in deiner Nähe über gemeinsame Hobbys, Events und Interessen.</p>
      <div class="hero-cta">
        <button class="btn btn-primary" style="height:54px;padding:0 32px;font-size:15.5px" @click="router.push({ name:'auth' })">
          Loslegen <Icon name="arrowRight" :size="18" />
        </button>
        <button class="btn btn-ghost" style="height:54px;padding:0 28px;font-size:15.5px" @click="router.push({ name:'entdecken' })">
          Events ansehen
        </button>
      </div>
    </section>

    <!-- Features -->
    <section class="feat-sec">
      <div class="feat-grid">
        <div v-for="f in features" :key="f.t" class="feat">
          <div class="feat-ic"><Icon :name="f.ic" :size="24" /></div>
          <h3>{{ f.t }}</h3>
          <p>{{ f.d }}</p>
        </div>
      </div>
    </section>

    <!-- CTA bottom -->
    <section class="cta-sec">
      <div class="cta-box">
        <h2>Bereit, deine Leute zu finden?</h2>
        <p>Tritt tausenden Menschen bei, die über Vibo neue Freundschaften geschlossen haben.</p>
        <button class="btn btn-primary" style="height:54px;padding:0 36px;font-size:15.5px" @click="router.push({ name:'auth' })">
          Jetzt starten <Icon name="arrowRight" :size="18" />
        </button>
      </div>
    </section>

    <footer class="intro-foot">© 2026 Vibo · Ein Hochschulprojekt</footer>
  </div>
</template>

<style scoped>
.intro{min-height:100vh;background:var(--paper)}
.intro-top{display:flex;align-items:center;justify-content:space-between;max-width:var(--maxw);margin:0 auto;padding:22px 32px}
.intro-logo{height:28px}

.hero-sec{position:relative;overflow:hidden;text-align:center;max-width:780px;margin:0 auto;padding:60px 24px 70px}
.hero-glow{position:absolute;top:-120px;left:50%;transform:translateX(-50%);width:600px;height:400px;background:radial-gradient(circle,var(--green-tint),transparent 65%);pointer-events:none}
.badge-pill{position:relative;display:inline-flex;align-items:center;gap:7px;background:var(--card);border:1px solid var(--line);box-shadow:var(--shadow-sm);padding:8px 16px;border-radius:var(--radius-pill);font-size:13px;font-weight:600;color:var(--green-600);margin-bottom:26px}
.hero-sec h1{position:relative;font-size:clamp(38px,6vw,62px);font-weight:800;letter-spacing:-.035em;line-height:1.03;margin-bottom:22px}
.hero-sec h1 span{color:var(--green)}
.hero-sec p{position:relative;font-size:18px;color:var(--muted);max-width:520px;margin:0 auto 36px;line-height:1.55}
.hero-cta{position:relative;display:flex;gap:14px;justify-content:center;flex-wrap:wrap}

.feat-sec{max-width:var(--maxw);margin:0 auto;padding:20px 32px 60px}
.feat-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}
.feat{background:var(--card);border:1px solid var(--line);border-radius:var(--radius-xl);padding:32px 28px;box-shadow:var(--shadow-sm);transition:.2s var(--ease)}
.feat:hover{box-shadow:var(--shadow-md);transform:translateY(-3px)}
.feat-ic{width:54px;height:54px;border-radius:16px;background:var(--green-tint);color:var(--green);display:flex;align-items:center;justify-content:center;margin-bottom:18px}
.feat h3{font-size:19px;font-weight:700;letter-spacing:-.01em;margin-bottom:9px}
.feat p{font-size:14.5px;color:var(--muted);line-height:1.55}

.cta-sec{max-width:var(--maxw);margin:0 auto;padding:0 32px 60px}
.cta-box{position:relative;overflow:hidden;text-align:center;background:linear-gradient(150deg,#4d7c4f,#3f6b43);border-radius:var(--radius-xl);padding:56px 32px;color:#fff;box-shadow:var(--shadow-md)}
.cta-box h2{font-size:30px;font-weight:800;letter-spacing:-.02em;margin-bottom:12px}
.cta-box p{font-size:16px;color:rgba(255,255,255,.85);max-width:440px;margin:0 auto 28px}
.cta-box .btn-primary{background:#fff;color:var(--green)}
.cta-box .btn-primary:hover{background:#f4f1e9}

.intro-foot{text-align:center;padding:30px;font-size:13px;color:var(--muted-2)}

@media(max-width:860px){
  .feat-grid{grid-template-columns:1fr}
  .hero-sec{padding:40px 20px 50px}
  .hero-cta{flex-direction:column}
  .hero-cta .btn{width:100%}
  .cta-box h2{font-size:25px}
}
</style>
