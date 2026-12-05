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
};

export const DEMO_ACCOUNT_LIST = Object.values(DEMO_ACCOUNTS);
