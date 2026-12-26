import { useState } from 'react'
import {
  productGroups,
  productCategories,
  normalizeProductText as normalize,
  resolveProductCategory,
} from '../data/productCategories.js'

const allProducts = 'همه محصولات'
const catalogCategories = [allProducts, ...productCategories]

export default function useProductFilters(products, requestedCategory, groupCategory) {
  const categories = catalogCategories
  const [query, setQuery] = useState('')
  const [activeCategory, setActiveCategory] = useState(() => {
    const category = resolveProductCategory(groupCategory || requestedCategory)
    return categories.includes(category) ? category : categories[0]
  })
  const visibleProducts = products.filter((product) => {
    const category = resolveProductCategory(product.category)
    const matchesCategory =
      activeCategory === allProducts ||
      (activeCategory === 'دام' &&
        !Object.values(productGroups).some((group) => group.category === category)) ||
      normalize(category) === normalize(activeCategory) ||
      (activeCategory === 'محلول تب برفکی' && normalize(product.name).includes('ویروگاردیا'))
    const matchesQuery = normalize(`${product.name} ${product.category} ${category}`).includes(
      normalize(query),
    )
    return matchesCategory && matchesQuery
  })
  return { query, setQuery, activeCategory, setActiveCategory, categories, visibleProducts }
}
