export const DEMO_ACCOUNTS = {
  customer: {
    role: 'customer',
    label: 'Customer',
    email: 'kefas@customer.com',
    password: 'customer123',
    portalPath: '/customer/login',
    portalName: 'Customer Portal',
  },
  barber: {
    role: 'barber',
    label: 'Barber',
    email: 'obo@barber.com',
    password: 'barber123',
    portalPath: '/barber/login',
    portalName: 'Barber Portal',
  },
  admin: {
    role: 'admin',
    label: 'Admin',
    email: 'webadmin@candycutz.com',
    password: 'admin123',
    portalPath: '/admin/login',
    portalName: 'Admin Portal',
  },
  superadmin: {
    role: 'superadmin',
    label: 'Super Admin',
    email: 'superadmin@candycutz.com',
    password: 'superadmin123',
    portalPath: '/superadmin/login',
    portalName: 'Super Admin Portal',
  },
};

export const DEMO_ACCOUNT_LIST = Object.values(DEMO_ACCOUNTS);
