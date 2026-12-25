import React from 'react'
import Icon from '../../../components/ui/Icon.jsx'

export const adminSections = [
  ['dashboard', 'پیشخوان', 'home'],
  ['products', 'محصولات', 'bag'],
  ['pages', 'راهکارها', 'shield'],
  ['articles', 'مقالات', 'document'],
  ['site', 'صفحات سایت', 'layout'],
  ['media', 'رسانه‌ها', 'image'],
  ['faqs', 'سؤالات متداول', 'help'],
  ['support', 'پشتیبانی', 'mail'],
  ['settings', 'تنظیمات سایت', 'settings'],
]

export default function AdminTabs({ activeTab, setActiveTab }) {
  const activeSection = ['about', 'contact', 'menus'].includes(activeTab) ? 'site' : activeTab
  return (
    <nav className="admin-nav" aria-label="بخش‌های مدیریت">
      {adminSections.map(([id, label, icon]) => (
        <button type="button" aria-current={activeSection === id ? 'page' : undefined}
          onClick={() => setActiveTab(id)} key={id}>
          <Icon name={icon} size={21} />
          {label}
        </button>
      ))}
    </nav>
  )
}
