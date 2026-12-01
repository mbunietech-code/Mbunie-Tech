import type { Product } from '../models/product.model';

export const PRODUCTS: Product[] = [
  {
    slug: 'mbunie-wifi',
    name: 'Mbunie WiFi',
    summary: 'Manage WiFi hotspot access with vouchers, using a web dashboard connected to an ESP32 device.',
    features: ['WiFi access vouchers', 'Web dashboard', 'ESP32 device connection'],
    url: '',
    image: '',
    published: true,
  },
  { slug: 'mbunie-shop', name: 'Mbunie Shop', summary: '', features: [], url: '', image: '', published: true },
  { slug: 'mbunie-mail', name: 'Mbunie Mail', summary: '', features: [], url: '', image: '', published: true },
  { slug: 'mbunie-vpn', name: 'Mbunie VPN', summary: '', features: [], url: '', image: '', published: true },
];
