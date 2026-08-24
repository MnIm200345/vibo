<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from '../stores/userStore.js'
import { useToastStore } from '../stores/toastStore.js'
import Icon from '../components/Icon.vue'
import logo from '../assets/logo.png'

const router = useRouter()
const userStore = useUserStore()
const toastStore = useToastStore()

// Modes: 'login', 'register', 'verify', 'forgot', 'reset'
const mode = ref('login')
const email = ref('')
const pass = ref('')
const passConfirm = ref('')
const name = ref('')
const code = ref('')
const loading = ref(false)
const errorMessage = ref('')
const showPassword = ref(false)
const showPasswordConfirm = ref(false)

function switchTab(newMode) {
  mode.value = newMode
  errorMessage.value = ''
  code.value = ''
  pass.value = ''
  passConfirm.value = ''
  showPassword.value = false
  showPasswordConfirm.value = false
}

async function handleSubmit() {
  errorMessage.value = ''
  loading.value = true
  
  try {
    if (mode.value === 'login') {
      if (!email.value || !pass.value) {
        throw new Error('Bitte fülle alle Felder aus.')
      }
      const res = await userStore.login(email.value, pass.value)
      if (res && res.needs_verification) {
        toastStore.show(res.message || 'Bitte verifiziere deine E-Mail.')
        mode.value = 'verify'
      } else {
        toastStore.show('Erfolgreich angemeldet! 👋')
        router.push({ name: 'entdecken' })
      }
    } 
    
    else if (mode.value === 'register') {
      if (!name.value || !email.value || !pass.value) {
        throw new Error('Bitte fülle alle Felder aus.')
      }
      const res = await userStore.register(name.value, email.value, pass.value)
      toastStore.show(res.message || 'Code wurde gesendet!')
      mode.value = 'verify'
    } 
    
    else if (mode.value === 'verify') {
      if (!code.value) {
        throw new Error('Bitte gib den Verifizierungscode ein.')
      }
      await userStore.verifyCode(email.value, code.value)
      toastStore.show('Konto erfolgreich aktiviert! 🎉')
      router.push({ name: 'entdecken' })
    } 
    
    else if (mode.value === 'forgot') {
      if (!email.value) {
        throw new Error('Bitte gib deine E-Mail-Adresse ein.')
      }
      const res = await userStore.forgotPassword(email.value)
      toastStore.show(res.message || 'Code gesendet!')
      mode.value = 'reset'
    } 
    
    else if (mode.value === 'reset') {
      if (!code.value || !pass.value || !passConfirm.value) {
        throw new Error('Bitte fülle alle Felder aus.')
      }
      if (pass.value !== passConfirm.value) {
        throw new Error('Passwörter stimmen nicht überein.')
      }
      const res = await userStore.resetPassword(email.value, code.value, pass.value, passConfirm.value)
      // Backend now auto-logs in after reset and returns a token
      if (res && res.token) {
        toastStore.show('Passwort zurückgesetzt und erfolgreich angemeldet! 🎉')
        router.push({ name: 'entdecken' })
      } else {
        toastStore.show('Passwort erfolgreich zurückgesetzt! Bitte melde dich an.')
        mode.value = 'login'
        pass.value = ''
        passConfirm.value = ''
        code.value = ''
      }
    }
  } catch (err) {
    if (err.response && err.response.data && err.response.data.errors) {
      const errors = err.response.data.errors
      errorMessage.value = Object.values(errors).flat().join(' ')
    } else if (err.response && err.response.data && err.response.data.message) {
      errorMessage.value = err.response.data.message
    } else {
      errorMessage.value = err.message || 'Etwas ist schiefgelaufen. Bitte versuche es erneut.'
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="auth">
    <aside class="brand">
      <div class="brand-glow brand-glow-1"></div>
      <div class="brand-glow brand-glow-2"></div>
      <div class="brand-top"><img :src="logo" alt="Vibo" class="brand-logo"></div>
      <div class="brand-mid">
        <h1>Finde deine<br><span>Leute.</span></h1>
        <p>Events, Hobbys und echte Treffen in deiner Nähe — alles an einem Ort.</p>
      </div>
      <div class="brand-stats">
        <div class="stat"><b>Lokales</b><span>Netzwerk</span></div>
        <div class="stat"><b>Echte</b><span>Erlebnisse</span></div>
        <div class="stat"><b>Sichere</b><span>Treffen</span></div>
      </div>
    </aside>

    <main class="panel">
      <div class="panel-inner">
        <div class="mobile-logo"><img :src="logo" alt="Vibo"></div>

        <div class="head">
          <h2 v-if="mode === 'login'">Willkommen zurück</h2>
          <h2 v-else-if="mode === 'register'">Konto erstellen</h2>
          <h2 v-else-if="mode === 'verify'">E-Mail verifizieren</h2>
          <h2 v-else-if="mode === 'forgot'">Passwort vergessen</h2>
          <h2 v-else-if="mode === 'reset'">Passwort zurücksetzen</h2>

          <p v-if="mode === 'login'">Schön, dass du wieder da bist.</p>
          <p v-else-if="mode === 'register'">Werde Teil der Community.</p>
          <p v-else-if="mode === 'verify'">Gib den Code ein, den wir dir gesendet haben.</p>
          <p v-else-if="mode === 'forgot'">Wir senden dir einen Code zum Zurücksetzen.</p>
          <p v-else-if="mode === 'reset'">Setze jetzt dein neues Passwort.</p>
        </div>

        <!-- Switch (Nur bei login/register anzeigen) -->
        <div v-if="mode === 'login' || mode === 'register'" class="switch-tabs">
          <div class="switch-ind" :class="{ right: mode === 'register' }"></div>
          <button class="switch-tab" :class="{ on: mode === 'login' }" @click="switchTab('login')">Anmelden</button>
          <button class="switch-tab" :class="{ on: mode === 'register' }" @click="switchTab('register')">Registrieren</button>
        </div>

        <!-- Error Message -->
        <div v-if="errorMessage" class="error-box">
          <Icon name="close" :size="16" />
          <span>{{ errorMessage }}</span>
        </div>



        <form class="form" @submit.prevent="handleSubmit">
          <!-- Register Name -->
          <div v-if="mode === 'register'" class="field">
            <Icon name="user" :size="17" class="ic" />
            <input v-model="name" type="text" placeholder="Dein Name" required>
          </div>

          <!-- Email (Nicht im verify/reset Mode benötigt) -->
          <div v-if="mode !== 'verify' && mode !== 'reset'" class="field">
            <Icon name="mail" :size="17" class="ic" />
            <input v-model="email" type="email" placeholder="deine@email.de" required>
          </div>

          <!-- Code Field (Nur im verify/reset Mode) -->
          <div v-if="mode === 'verify' || mode === 'reset'" class="field">
            <Icon name="check" :size="17" class="ic" />
            <input v-model="code" type="text" placeholder="6-stelliger Code (z.B. 123456)" required maxlength="6">
          </div>

          <!-- Password (Für login, register, reset) -->
          <div v-if="mode === 'login' || mode === 'register' || mode === 'reset'" class="field">
            <Icon name="lock" :size="17" class="ic" />
            <input v-model="pass" :type="showPassword ? 'text' : 'password'" placeholder="Passwort" required>
            <button type="button" class="eye-btn" @click="showPassword = !showPassword" tabindex="-1">
              <Icon :name="showPassword ? 'eyeOff' : 'eye'" :size="17" />
            </button>
          </div>

          <!-- Password Confirmation (Nur im reset Mode) -->
          <div v-if="mode === 'reset'" class="field">
            <Icon name="lock" :size="17" class="ic" />
            <input v-model="passConfirm" :type="showPasswordConfirm ? 'text' : 'password'" placeholder="Passwort bestätigen" required>
            <button type="button" class="eye-btn" @click="showPasswordConfirm = !showPasswordConfirm" tabindex="-1">
              <Icon :name="showPasswordConfirm ? 'eyeOff' : 'eye'" :size="17" />
            </button>
          </div>

          <!-- Forgot Password Link -->
          <div v-if="mode === 'login'" class="forgot" @click="switchTab('forgot')">
            Passwort vergessen?
          </div>

          <!-- Submit Button -->
          <button class="btn btn-primary btn-block" style="height:52px;margin-top:4px" :disabled="loading">
            <span v-if="loading" class="spinner-small"></span>
            <span v-else>
              <template v-if="mode === 'login'">Anmelden</template>
              <template v-else-if="mode === 'register'">Konto erstellen</template>
              <template v-else-if="mode === 'verify'">Code bestätigen</template>
              <template v-else-if="mode === 'forgot'">Code anfordern</template>
              <template v-else-if="mode === 'reset'">Passwort speichern</template>
            </span>
            <Icon v-if="!loading" name="arrowRight" :size="18" />
          </button>

          <!-- Back Link for other modes -->
          <div v-if="mode !== 'login' && mode !== 'register'" class="back-link" @click="switchTab('login')">
            <Icon name="back" :size="14" /> Zurück zum Login
          </div>
        </form>
      </div>
    </main>
  </div>
</template>

<style scoped>
.auth{display:grid;grid-template-columns:1fr 1fr;min-height:100vh;background:var(--paper)}

.brand{position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;padding:48px 44px;background:linear-gradient(150deg,#4d7c4f 0%,#3f6b43 55%,#345638 100%);color:#fff}
.brand-glow{position:absolute;border-radius:50%;filter:blur(60px);opacity:.45;pointer-events:none}
.brand-glow-1{width:340px;height:340px;background:#a9c98f;top:-80px;right:-60px}
.brand-glow-2{width:300px;height:300px;background:#f0d98a;bottom:-90px;left:-70px;opacity:.3}
.brand-top{position:relative;z-index:1}
.brand-logo{height:28px;width:auto;object-fit:contain}
.brand-mid{position:relative;z-index:1}
.brand-mid h1{font-size:clamp(34px,4.4vw,54px);font-weight:800;line-height:1.04;letter-spacing:-.03em;margin-bottom:18px}
.brand-mid h1 span{color:#f0d98a}
.brand-mid p{font-size:16px;line-height:1.6;max-width:340px;color:rgba(255,255,255,.85)}
.brand-stats{position:relative;z-index:1;display:flex;gap:30px}
.stat b{font-size:24px;font-weight:800;display:block;line-height:1}
.stat span{font-size:12px;color:rgba(255,255,255,.7)}

.panel{display:flex;align-items:center;justify-content:center;padding:40px 24px}
.panel-inner{width:100%;max-width:392px}
.mobile-logo{display:none;text-align:center;margin-bottom:26px}
.mobile-logo img{height:28px;width:auto;object-fit:contain;margin:0 auto}
.head{margin-bottom:22px}
.head h2{font-size:27px;font-weight:800;letter-spacing:-.02em;margin-bottom:5px}
.head p{font-size:14.5px;color:var(--muted)}

/* Switch */
.switch-tabs{position:relative;display:flex;background:var(--sand);border-radius:14px;padding:5px;margin-bottom:22px}
.switch-ind{position:absolute;top:5px;left:5px;width:calc(50% - 5px);height:calc(100% - 10px);background:var(--card);border-radius:10px;box-shadow:var(--shadow-sm);transition:transform .28s var(--ease)}
.switch-ind.right{transform:translateX(100%)}
.switch-tab{position:relative;z-index:1;flex:1;padding:11px;border:none;background:none;font-size:14.5px;font-weight:600;color:var(--muted);cursor:pointer;transition:.2s var(--ease)}
.switch-tab.on{color:var(--green)}

.form{display:flex;flex-direction:column;gap:12px}
.forgot{align-self:flex-end;font-size:13px;font-weight:600;color:var(--green);cursor:pointer}
.forgot:hover{text-decoration:underline}

.eye-btn {
  background: none;
  border: none;
  padding: 4px;
  cursor: pointer;
  color: var(--muted-2);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: color 0.2s;
}
.eye-btn:hover {
  color: var(--green);
}

/* Nativen Browser-Augen-Button komplett ausblenden (Chrome, Edge, IE, Safari) */
input[type="password"]::-ms-reveal,
input[type="password"]::-ms-clear,
input[type="password"]::-webkit-contacts-auto-fill-button,
input[type="password"]::-webkit-credentials-auto-fill-button {
  display: none !important;
  visibility: hidden !important;
  pointer-events: none !important;
}
input::-webkit-password-toggle-button,
input::password-toggle-button {
  display: none !important;
}

.error-box {
  display: flex;
  align-items: center;
  gap: 10px;
  background-color: #fdf2f2;
  border: 1px solid #f8b4b4;
  color: var(--danger);
  padding: 12px 16px;
  border-radius: 12px;
  font-size: 13.5px;
  margin-bottom: 16px;
}



.back-link {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  font-size: 13.5px;
  font-weight: 600;
  color: var(--muted);
  cursor: pointer;
  margin-top: 12px;
  transition: color 0.2s;
}
.back-link:hover {
  color: var(--ink);
}

.spinner-small {
  display: inline-block;
  width: 18px;
  height: 18px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 50%;
  border-top-color: #fff;
  animation: spin 0.8s ease-in-out infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@media(max-width:860px){
  .auth{grid-template-columns:1fr}
  .brand{display:none}
  .mobile-logo{display:block}
  .panel{padding:32px 22px;min-height:100vh}
}
</style>
