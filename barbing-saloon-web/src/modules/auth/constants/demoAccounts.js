export const DEMO_ACCOUNTS = {
  customer: {
    role: 'customer',
    label: 'Customer',
    email: 'kefas@customer.com',
    portalPath: '/customer/login',
    portalName: 'Customer Portal',
  },
  barber: {
    role: 'barber',
    label: 'Barber',
    email: 'obo@barber.com',
    portalPath: '/barber/login',
    portalName: 'Barber Portal',
  },
  admin: {
    role: 'admin',
    label: 'Admin',
    email: 'webadmin@candycutz.com',
    portalPath: '/admin/login',
    portalName: 'Admin Portal',
  },
  superadmin: {
    role: 'super_admin',
    label: 'Super Admin',
    email: 'superadmin@candycutz.com',
    portalPath: '/superadmin/login',
    portalName: 'Super Admin Portal',
  },
};

export const DEMO_ACCOUNT_LIST = Object.values(DEMO_ACCOUNTS);
