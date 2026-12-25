import React, { useEffect, useState } from 'react'
import { productCategories, resolveProductCategory } from '../../products/data/productCategories.js'
import { resolveMediaUrl } from '../../../services/api/client.js'
import ImageDimensions from './ImageDimensions.jsx'

export default function ProductForm({ busy, createProduct, product = null }) {
  const [selectedImage, setSelectedImage] = useState(null)
  const [previewUrl, setPreviewUrl] = useState('')
  useEffect(() => {
    if (!selectedImage) {
      setPreviewUrl('')
      return
    }
    const url = URL.createObjectURL(selectedImage)
    setPreviewUrl(url)
    return () => URL.revokeObjectURL(url)
  }, [selectedImage])
  return (
    <form id="admin-product-editor-form" className="admin-product-form admin-details-form"
      onSubmit={createProduct}>
      <fieldset className="admin-product-fields admin-surface" disabled={busy}>
      <h2>اطلاعات محصول</h2>
      <label>
        نام محصول
        <input name="name" type="text" minLength="2" maxLength="120" defaultValue={product?.name || ''} required />
      </label>
      <div className="form-row">
        <label>
          دسته‌بندی
          <select name="category" defaultValue={resolveProductCategory(product?.category) || ''} required>
            <option value="" disabled>انتخاب دسته‌بندی</option>
            {productCategories.map((category) => (
              <option value={category} key={category}>{category}</option>
            ))}
          </select>
        </label>
        <label>
          قیمت (تومان)
          <input name="price" type="number" dir="ltr" min="0" max="2000000000" defaultValue={product?.price ?? ''} required />
        </label>
      </div>
      <div className="form-row">
        <label>
          نوع بسته‌بندی
          <select name="shape" defaultValue={product?.shape || 'bottle'}>
            <option value="bottle">بطری</option>
            <option value="spray">اسپری</option>
            <option value="tin">قوطی</option>
            <option value="jar">کاسه‌ای</option>
          </select>
        </label>
        <label>
          رنگ نمایشی
          <select name="tone" defaultValue={product?.tone || 'olive'}>
            <option value="olive">سبز زیتونی</option>
            <option value="wine">زرشکی</option>
            <option value="amber">کهربایی</option>
            <option value="cream">کرم</option>
          </select>
        </label>
      </div>
      <label>
        برچسب <small>(اختیاری)</small>
        <input name="badge" type="text" placeholder="جدید یا پرفروش" maxLength="30" defaultValue={product?.badge || ''} />
      </label>
      <label>
        شناسه انگلیسی
        <input name="slug" type="text" dir="ltr" placeholder="hoof-care-oil" maxLength="80"
          defaultValue={product?.slug || ''} pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required />
      </label>
      </fieldset>
      <fieldset className="admin-product-media" disabled={busy}>
      <div className="admin-surface admin-image-card">
      <h2>تصویر محصول</h2>
      {(selectedImage || product?.image_url) && (
        <div className="admin-product-image-preview">
          <img src={previewUrl || resolveMediaUrl(product?.image_url)} alt={product?.name || 'پیش‌نمایش تصویر محصول'} />
          {product?.image_url && <label className="admin-check danger">
            <input name="remove_image" type="checkbox" /> حذف تصویر فعلی
          </label>}
        </div>
      )}
      <label className="admin-file">
        {product ? 'جایگزینی تصویر محصول' : 'تصویر محصول'} <small>JPG، PNG یا WebP تا ۳ مگابایت{product && '؛ بدون انتخاب فایل، تصویر قبلی حفظ می‌شود'}</small>
        <small>اندازه پیشنهادی: ۱۰۰۰ × ۱۰۰۰ پیکسل؛ عکس عمودی یا افقی هم بدون برش نمایش داده می‌شود.</small>
        <input name="image" type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => setSelectedImage(event.target.files?.[0] || null)} />
        <ImageDimensions file={selectedImage} src={!selectedImage ? resolveMediaUrl(product?.image_url) : undefined} />
      </label>
      </div>
      <label className="admin-surface admin-featured-toggle">
        <span><strong>نمایش در صفحه اصلی</strong><small>محصولات پیشنهادی</small></span>
        <input name="featured" type="checkbox" role="switch" defaultChecked={product?.featured || false} />
      </label>
      </fieldset>
    </form>
  )
}
