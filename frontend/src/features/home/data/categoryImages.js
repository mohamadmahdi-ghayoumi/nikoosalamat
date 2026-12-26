import { solutionTopics } from '../../../config/solutions.js'

const solutionPath = Object.fromEntries(solutionTopics.map(({ id, path }) => [id, path]))

export const categoryImages = [
  {
    image: '/images/categories/hoof-care-unlabelled.jpg',
    label: 'مراقبت از سُم',
    alt: 'مراقبت از سُم؛ ارتقای بهداشت و سلامت اندام حرکتی',
    path: solutionPath['hoof-care'],
  },
  {
    image: '/images/categories/disinfectants-unlabelled.jpg',
    label: 'ضدعفونی کننده ها',
    alt: 'ضدعفونی کننده ها؛ بهداشت محیط و تجهیزات',
    path: solutionPath.disinfection,
  },
  {
    image: '/images/categories/fly-control-unlabelled.jpg',
    label: 'مقابله با مگس',
    alt: 'مقابله با مگس؛ راهکارهای مؤثر برای کنترل مگس',
    path: solutionPath['fly-control'],
  },
  {
    image: '/images/categories/green-fertilizers-unlabelled.jpg',
    label: 'کودهای سبز',
    alt: 'کودهای سبز؛ رویکردی طبیعی برای تقویت خاک و گیاهان',
    path: solutionPath['green-fertilizers'],
  },
  {
    image: '/images/categories/udder-health-unlabelled.jpg',
    label: 'سلامت پستان',
    alt: 'سلامت پستان؛ مراقبت روزانه و حمایت از سلامت گله',
    path: solutionPath['udder-health'],
  },
  {
    image: '/images/categories/horse-hygiene-unlabelled.jpg',
    label: 'بهداشت و سلامت اسب',
    alt: 'بهداشت و سلامت اسب؛ محصولات کاربردی برای مراقبت حرفه‌ای',
    path: solutionPath['horse-care'],
  },
  {
    image: '/images/categories/foot-and-mouth-solution-unlabelled.jpg',
    label: 'تب برفکی',
    alt: 'تب برفکی؛ کنترل بیماری و بهبود زخم‌های دهانی',
    path: solutionPath['foot-and-mouth'],
  },
]
