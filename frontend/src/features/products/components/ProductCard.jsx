import React from 'react'
import ProductVisual from './ProductVisual.jsx'
import { productPath } from '../utils/products.js'

export default function ProductCard({ product, navigate }) {
  const path = productPath(product)
  return (
    <a className="farm-product" href={path} onClick={(event) => navigate(event, path)}>
      <ProductVisual product={product} />
      <strong>{product.name}</strong>
    </a>
  )
}
