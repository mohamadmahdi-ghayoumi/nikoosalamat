import { solutionItems, solutionTopics, updateSolutionMenuLinks } from './solutions.js'

const productLinks = {
  '/about#horses': '/products?group=horses',
  '/about#agriculture': '/products?group=agriculture',
  '/about#human': '/products?group=human',
}

export const navigationItems = [
  { label: 'خانه', path: '/' },
  {
    label: 'محصولات',
    path: '/products',
    children: [
      {
        label: 'دام',
        path: '/products',
        children: [
          { label: 'هوف ژل فارمیوکِر', path: '/products/1' },
          { label: 'پماد پستان فارمیوکِر', path: '/products/2' },
          { label: 'محلول ویروگاردیا', path: '/products/3' },
          { label: 'اسپری سم فارمیوکِر', path: '/products/4' },
          { label: 'پاک‌کننده سم فارمیوکِر', path: '/products/6' },
        ],
      },
      { label: 'اسب', path: productLinks['/about#horses'] },
      { label: 'کشاورزی', path: productLinks['/about#agriculture'] },
      { label: 'انسانی', path: productLinks['/about#human'] },
    ],
  },
  {
    label: 'مجله نیکو سلامت',
    path: '/mag/',
    activePaths: ['/mag', '/articles'],
  },
  {
    label: 'راهکارها',
    path: '/solutions',
    activePaths: [
      ...new Set([...solutionTopics, ...solutionItems].map((item) => item.path)),
    ],
    children: solutionTopics.map(({ label, path }) => ({ label, path })),
  },
  {
    label: 'درباره ما',
    path: '/about',
    children: [
      { label: 'حال نیکو سلامت', path: '/about#company' },
      { label: 'فارمیوکِر', path: '/about#pharmucare' },
      { label: 'حوزه های فعالیت', path: '/about#fields' },
      { label: 'گواهینامه ها و افتخارات', path: '/about#certificates' },
    ],
  },
  {
    label: 'ارتباط با ما',
    path: '/contact',
    children: [
      { label: 'تماس با ما', path: '/contact#contact-form' },
      { label: 'سؤالات متداول', path: '/contact#faq' },
      { label: 'همکاری در فروش', path: '/contact#sales' },
    ],
  },
]

export function siteNavigation(config) {
  if (!config.navigation) return navigationItems
  const solutionPaths = navigationItems.find((item) => item.path === '/solutions').activePaths
  return config.navigation.map((item) => {
    if (item.path === '/products' && item.children) {
      return {
        ...item,
        children: item.children.map((child) =>
          Object.hasOwn(productLinks, child.path) ? { ...child, path: productLinks[child.path] } : child,
        ),
      }
    }
    if (item.path === '/solutions') {
      return {
        ...item,
        activePaths: [...new Set([...(item.activePaths || []), ...solutionPaths])],
        ...(item.children ? { children: updateSolutionMenuLinks(item.children) } : {}),
      }
    }
    return item
  })
}
