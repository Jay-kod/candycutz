import {
  Sparkles,
  Sparkle,
  Crown,
  Flame,
  Award,
  Star,
  Gem,
  Trophy,
  Shield,
  ShieldCheck,
  Heart,
  Zap,
  Camera,
  Image,
  Palette,
  Wand2,
  Feather,
  User,
  Users,
  Smile,
  Clock,
  Calendar,
  Tag,
  Gift,
  Shirt,
  Watch,
  Coffee,
  Sun,
  Moon,
  Layers,
  Compass,
  Bookmark,
  CheckCircle,
  BadgeCheck,
  Building,
  Store,
  ShoppingBag,
  TrendingUp,
  ThumbsUp,
  Briefcase,
} from 'lucide-vue-next';
import BarberBrush from '@tabler/icons-vue/icons/IconBrush';
import BarberCut from '@tabler/icons-vue/icons/IconCut';
import BarberBlade from '@tabler/icons-vue/icons/IconBlade';
import BarberSpray from '@tabler/icons-vue/icons/IconSpray';
import CurlyHair from '@tabler/icons-vue/icons/IconCurlyLoop';
import HairWash from '@tabler/icons-vue/icons/IconWash';
import WashHands from '@tabler/icons-vue/icons/IconWashHand';
import FaceLineup from '@tabler/icons-vue/icons/IconFaceId';
import BarberEye from '@tabler/icons-vue/icons/IconEye';
import BarberTools from '@tabler/icons-vue/icons/IconTools';
import BarberChair from '@tabler/icons-vue/icons/IconChairDirector';
import SalonChair from '@tabler/icons-vue/icons/IconArmchair';
import GroomingBottle from '@tabler/icons-vue/icons/IconBottle';
import Barbershop from '@tabler/icons-vue/icons/IconBuildingStore';
import MaleClient from '@tabler/icons-vue/icons/IconMan';
import FemaleClient from '@tabler/icons-vue/icons/IconWoman';
import Moustache from '@tabler/icons-vue/icons/IconMoustache';
import Razor from '@tabler/icons-vue/icons/IconRazor';
import ElectricRazor from '@tabler/icons-vue/icons/IconRazorElectric';
import BarberScissors from '@tabler/icons-vue/icons/IconScissors';

export const ICON_COMPONENTS = {
  // Barber & Grooming
  scissors: BarberScissors,
  'scissors-dashed': BarberCut,
  haircut: BarberScissors,
  cut: BarberCut,
  trim: BarberScissors,
  brush: BarberBrush,
  razor: Razor,
  'electric-razor': ElectricRazor,
  'razor-electric': ElectricRazor,
  blade: BarberBlade,
  moustache: Moustache,
  beard: Moustache,
  clipper: ElectricRazor,
  spray: BarberSpray,
  'spray-can': BarberSpray,
  'curly-loop': CurlyHair,
  curl: CurlyHair,
  wash: HairWash,
  'wash-hand': WashHands,
  'face-id': FaceLineup,
  tools: BarberTools,
  'chair-director': BarberChair,
  'barber-chair': BarberChair,
  armchair: SalonChair,
  bottle: GroomingBottle,
  'grooming-product': GroomingBottle,
  barbershop: Barbershop,
  'building-store': Barbershop,
  man: MaleClient,
  woman: FemaleClient,
  shave: Razor,
  feather: Feather,

  // Luxury & VIP
  crown: Crown,
  vip: Crown,
  gem: Gem,
  diamond: Gem,
  trophy: Trophy,
  award: Award,
  star: Star,
  sparkles: Sparkles,
  sparkle: Sparkle,
  flame: Flame,
  fire: Flame,
  badge: BadgeCheck,
  'badge-check': BadgeCheck,

  // Media & Creative
  camera: Camera,
  photo: Camera,
  gallery: Camera,
  image: Image,
  wand: Wand2,
  palette: Palette,
  art: Palette,
  layers: Layers,
  eye: BarberEye,

  // People & Community
  user: User,
  'user-group': Users,
  users: Users,
  family: Users,
  kids: Smile,
  smile: Smile,
  heart: Heart,
  thumbsup: ThumbsUp,
  'thumbs-up': ThumbsUp,

  // Lifestyle & Atmosphere
  store: Store,
  building: Building,
  shop: Building,
  lounge: Coffee,
  coffee: Coffee,
  shirt: Shirt,
  style: Shirt,
  watch: Watch,
  sun: Sun,
  moon: Moon,
  night: Moon,

  // General, Time & Badges
  clock: Clock,
  calendar: Calendar,
  zap: Zap,
  speed: Zap,
  fast: Zap,
  shield: Shield,
  'shield-check': ShieldCheck,
  tag: Tag,
  gift: Gift,
  package: Gift,
  bag: ShoppingBag,
  briefcase: Briefcase,
  trending: TrendingUp,
  compass: Compass,
  bookmark: Bookmark,
  check: CheckCircle,
  'check-circle': CheckCircle,
};

export const ICON_GROUPS = [
  { key: 'all', name: 'All' },
  { key: 'barber', name: 'Barbering' },
  { key: 'luxury', name: 'VIP & Luxury' },
  { key: 'media', name: 'Media & Photo' },
  { key: 'lounge', name: 'Lounge & Style' },
  { key: 'general', name: 'Badges & Time' },
];

export const ICONS_CATALOG = [
  // Barber & Haircuts
  { key: 'scissors', name: 'Scissors', group: 'barber', tags: 'cut hair trim barbering shears' },
  { key: 'scissors-dashed', name: 'Detail Cut', group: 'barber', tags: 'scissors line fade trim' },
  { key: 'brush', name: 'Color Brush', group: 'barber', tags: 'dye color highlight tint brush' },
  { key: 'spray-can', name: 'Spray Can', group: 'barber', tags: 'mist aerosol spray hold styling' },
  { key: 'droplet', name: 'Wash & Oil', group: 'barber', tags: 'water shampoo treatment oil care' },
  { key: 'feather', name: 'Smooth Finish', group: 'barber', tags: 'gentle feather soft skin light' },
  { key: 'user', name: 'Men & Cuts', group: 'barber', tags: 'client person adult male styling' },
  { key: 'user-group', name: 'Junior & Group', group: 'barber', tags: 'kids youth family student cuts' },
  { key: 'smile', name: 'Kids Cuts', group: 'barber', tags: 'happy young children fun' },

  // VIP & Luxury
  { key: 'crown', name: 'Royal Crown', group: 'luxury', tags: 'vip king royal executive luxury' },
  { key: 'sparkles', name: 'Sparkles', group: 'luxury', tags: 'clean shine fresh glow beard' },
  { key: 'sparkle', name: 'Sparkle Star', group: 'luxury', tags: 'shine glint clean special' },
  { key: 'flame', name: 'Fire / Trend', group: 'luxury', tags: 'hot trending popular transformation fire' },
  { key: 'gem', name: 'Diamond / Gem', group: 'luxury', tags: 'premium jewel crystal exclusive' },
  { key: 'trophy', name: 'Trophy / Best', group: 'luxury', tags: 'award champion best signature' },
  { key: 'award', name: 'Badge Award', group: 'luxury', tags: 'certificate ribbon certified master' },
  { key: 'star', name: 'Star Service', group: 'luxury', tags: 'featured favorite premier top' },
  { key: 'badge-check', name: 'Verified Cut', group: 'luxury', tags: 'guarantee certified approved check' },

  // Media & Creative
  { key: 'camera', name: 'Camera', group: 'media', tags: 'photo picture gallery shot portrait' },
  { key: 'image', name: 'Portfolio', group: 'media', tags: 'picture visual art photo work' },
  { key: 'wand', name: 'Transformation', group: 'media', tags: 'magic makeover before after wand' },
  { key: 'palette', name: 'Color Art', group: 'media', tags: 'art creative design dye palette' },
  { key: 'layers', name: 'Fade & Layers', group: 'media', tags: 'texture blend taper fade layers' },
  { key: 'eye', name: 'Eye & Brows', group: 'media', tags: 'brows shape facial detail look' },

  // Lounge & Style
  { key: 'store', name: 'Shop Front', group: 'lounge', tags: 'barbershop salon parlor studio' },
  { key: 'building', name: 'Architecture', group: 'lounge', tags: 'branch location interior space' },
  { key: 'coffee', name: 'Lounge Cafe', group: 'lounge', tags: 'espresso relax wait drink hospitality' },
  { key: 'shirt', name: 'Executive Style', group: 'lounge', tags: 'formal suiting grooming outfit' },
  { key: 'watch', name: 'Watch / Time', group: 'lounge', tags: 'wrist luxury accessory time' },
  { key: 'sun', name: 'Day / Fresh', group: 'lounge', tags: 'morning bright day outdoor' },
  { key: 'moon', name: 'Night / Shave', group: 'lounge', tags: 'dark evening late night' },
  { key: 'heart', name: 'Care & Love', group: 'lounge', tags: 'wellness therapy health favorite' },

  // Badges & Time
  { key: 'clock', name: 'Time / Speed', group: 'general', tags: 'quick minutes duration appointment' },
  { key: 'calendar', name: 'Schedule', group: 'general', tags: 'booking event date session' },
  { key: 'zap', name: 'Express Cut', group: 'general', tags: 'fast quick instant power bolt' },
  { key: 'shield', name: 'Sanitized', group: 'general', tags: 'protection hygiene clean safe' },
  { key: 'shield-check', name: 'Hygiene Verified', group: 'general', tags: 'safe clean sterilized check' },
  { key: 'tag', name: 'Special Tag', group: 'general', tags: 'promo label discount category' },
  { key: 'gift', name: 'Package Gift', group: 'general', tags: 'combo bundle present bonus' },
  { key: 'bag', name: 'Grooming Kit', group: 'general', tags: 'retail product bag shop' },
  { key: 'briefcase', name: 'Executive Pack', group: 'general', tags: 'business corporate pro' },
  { key: 'trending', name: 'Trending Style', group: 'general', tags: 'popular rising hot cuts' },
  { key: 'compass', name: 'Signature Guide', group: 'general', tags: 'explore style direction' },
  { key: 'bookmark', name: 'Saved Pick', group: 'general', tags: 'favorite saved bookmark' },
  { key: 'check-circle', name: 'Completed', group: 'general', tags: 'done confirmed approved ok' },
  { key: 'thumbs-up', name: 'Satisfaction', group: 'general', tags: 'review praise rating thumbs' },
];

export const BARBER_CATEGORY_ICONS = [
  { key: 'scissors', name: 'Haircut', group: 'barber', tags: 'hair haircut cut trim barber' },
  { key: 'cut', name: 'Detail Cut', group: 'barber', tags: 'haircut precision taper barber' },
  { key: 'razor', name: 'Straight Razor', group: 'barber', tags: 'shave beard razor blade barber' },
  { key: 'electric-razor', name: 'Electric Razor / Clippers', group: 'barber', tags: 'electric razor clipper fade barber' },
  { key: 'blade', name: 'Razor Blade', group: 'barber', tags: 'blade razor shave barber' },
  { key: 'moustache', name: 'Beard & Moustache', group: 'barber', tags: 'beard moustache facial hair barber' },
  { key: 'brush', name: 'Barber Brush', group: 'barber', tags: 'brush styling beard barber' },
  { key: 'spray', name: 'Styling Spray', group: 'barber', tags: 'spray hair styling hold barber' },
  { key: 'curly-loop', name: 'Curly Hair', group: 'barber', tags: 'curl curly hair texture style' },
  { key: 'wash', name: 'Hair Wash', group: 'barber', tags: 'wash shampoo rinse hair barber' },
  { key: 'wash-hand', name: 'Clean Hands', group: 'barber', tags: 'hygiene hand wash clean barber' },
  { key: 'face-id', name: 'Face Line-up', group: 'barber', tags: 'face lineup facial shape grooming' },
  { key: 'eye', name: 'Brows & Detail', group: 'barber', tags: 'eyebrow eyes detail grooming barber' },
  { key: 'tools', name: 'Barber Tool Kit', group: 'barber', tags: 'tools kit equipment barber' },
  { key: 'chair-director', name: 'Barber Chair', group: 'barber', tags: 'chair barber seat shop' },
  { key: 'armchair', name: 'Salon Seating', group: 'barber', tags: 'chair seat waiting salon shop' },
  { key: 'bottle', name: 'Grooming Products', group: 'barber', tags: 'bottle oil shampoo product barber' },
  { key: 'barbershop', name: 'Barbershop', group: 'barber', tags: 'shop salon studio barber location' },
  { key: 'man', name: "Men's Grooming", group: 'barber', tags: 'man mens haircut barber client' },
  { key: 'woman', name: "Women's Grooming", group: 'barber', tags: 'woman haircut barber client' },
];

export const BARBER_ICON_GROUPS = ICON_GROUPS.filter(group => group.key === 'barber');

const BARBER_ICON_KEYS = new Set(BARBER_CATEGORY_ICONS.map(icon => icon.key));
const BARBER_ICON_ALIASES = {
  'scissors-dashed': 'cut',
  haircut: 'scissors',
  trim: 'scissors',
  'razor-electric': 'electric-razor',
  clipper: 'electric-razor',
  beard: 'moustache',
  shave: 'razor',
  'spray-can': 'spray',
  droplet: 'wash',
  water: 'wash',
  'building-store': 'barbershop',
  'barber-chair': 'chair-director',
  'grooming-product': 'bottle',
  curl: 'curly-loop'
};

export function normalizeBarberCategoryIcon(name, fallback = 'scissors') {
  const normalize = value => String(value || '').trim().toLowerCase().replace(/_/g, '-');
  const normalizedFallback = normalize(fallback);
  const safeFallback = BARBER_ICON_KEYS.has(normalizedFallback) ? normalizedFallback : 'scissors';
  const normalized = BARBER_ICON_ALIASES[normalize(name)] || normalize(name);

  return BARBER_ICON_KEYS.has(normalized) ? normalized : safeFallback;
}

export function resolveCategoryIcon(name, fallback = 'scissors') {
  const key = normalizeBarberCategoryIcon(name, fallback);
  return ICON_COMPONENTS[key] || BarberScissors;
}

export function getCategoryIconLabel(name) {
  if (!name) return '';
  const normalized = normalizeBarberCategoryIcon(name);
  const found = BARBER_CATEGORY_ICONS.find(icon => icon.key === normalized);
  return found ? found.name : 'Scissors';
}
