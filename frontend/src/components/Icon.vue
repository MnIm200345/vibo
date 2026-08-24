<script setup>
// Zentrale Icon-Komponente (lucide). Statt Emojis -> saubere SVG-Icons.
import {
  Search, Bell, SlidersHorizontal, MessageCircle, Map, Calendar,
  User, MapPin, Plus, Paperclip, Camera, Send, ArrowLeft, Check,
  Heart, Lock, Pencil, Users, ChevronRight, Settings, Clock, X,
  Github, Mail, ArrowRight, Sparkles, Dumbbell, Music, Palette,
  Activity, Camera as CameraIcon, UtensilsCrossed, Gamepad2,
  Leaf, BookOpen, Bike, Music2, Mountain, Trophy, MoreVertical,
  Eye, EyeOff
} from 'lucide-vue-next'

const MAP = {
  search: Search,
  bell: Bell,
  filter: SlidersHorizontal,
  chat: MessageCircle,
  map: Map,
  calendar: Calendar,
  user: User,
  pin: MapPin,
  plus: Plus,
  paperclip: Paperclip,
  camera: Camera,
  send: Send,
  back: ArrowLeft,
  check: Check,
  heart: Heart,
  lock: Lock,
  edit: Pencil,
  users: Users,
  chevron: ChevronRight,
  settings: Settings,
  clock: Clock,
  close: X,
  github: Github,
  mail: Mail,
  arrowRight: ArrowRight,
  sparkles: Sparkles,
  yoga: Dumbbell,
  music: Music,
  art: Palette,
  sport: Activity,
  football: Trophy,
  foto: CameraIcon,
  cooking: UtensilsCrossed,
  gaming: Gamepad2,
  nature: Leaf,
  reading: BookOpen,
  cycling: Bike,
  dancing: Music2,
  climbing: Mountain,
  moreVertical: MoreVertical,
  eye: Eye,
  eyeOff: EyeOff
}

const props = defineProps({
  name: { type: String, required: true },
  size: { type: [Number, String], default: 20 },
  strokeWidth: { type: [Number, String], default: 2 }
})
</script>

<template>
  <!-- Custom Soccer ball SVG -->
  <svg 
    v-if="name === 'soccer'" 
    :width="Number(size)" 
    :height="Number(size)" 
    viewBox="0 0 24 24" 
    fill="none" 
    stroke="currentColor" 
    :stroke-width="Number(strokeWidth)" 
    stroke-linecap="round" 
    stroke-linejoin="round"
  >
    <circle cx="12" cy="12" r="10" />
    <path d="m12 12-4-2.5V5M12 12l4-2.5V5M12 12v5.5l-3.5 2M12 17.5l3.5 2M8 9.5 4.5 11M16 9.5l3.5 1" />
  </svg>
  
  <component v-else :is="MAP[name]" :size="Number(size)" :stroke-width="Number(strokeWidth)" />
</template>
