import { defineType, defineField, defineArrayMember } from 'sanity'
import { StarIcon } from '@sanity/icons/Star'

export const topPick = defineType({
  name: 'topPick',
  title: 'Top Pick Product',
  type: 'document',
  icon: StarIcon,
  fields: [
    defineField({ name: 'name', title: 'Product / Marketplace Name', type: 'string', validation: (r) => r.required() }),
    defineField({
      name: 'category',
      title: 'Category',
      type: 'string',
      options: {
        list: [
          { title: 'Mobility', value: 'mobility' },
          { title: 'Glare & Lighting', value: 'glare-lighting' },
          { title: 'Magnification', value: 'magnification' },
          { title: 'Home & Daily Tasks', value: 'home-daily' },
          { title: 'Free Assistive Apps', value: 'free-apps' },
          { title: 'Specialist Marketplaces', value: 'marketplaces' },
        ],
      },
      validation: (r) => r.required(),
    }),
    defineField({ name: 'tagline', title: 'Tagline', type: 'string', validation: (r) => r.required() }),
    defineField({ name: 'rpBenefit', title: 'Why It Helps with RP (Review Evidence)', type: 'text', rows: 3, validation: (r) => r.required() }),
    defineField({ name: 'regionNote', title: 'Regional Availability', type: 'string' }),
    defineField({ name: 'pricingNote', title: 'Dated Pricing Note', type: 'string' }),
    defineField({
      name: 'links',
      title: 'Official Seller / Download Links',
      type: 'array',
      of: [
        defineArrayMember({
          type: 'object',
          fields: [
            defineField({ name: 'label', title: 'Button Label', type: 'string', validation: (r) => r.required() }),
            defineField({ name: 'url', title: 'Official URL', type: 'url', validation: (r) => r.required() }),
          ],
        }),
      ],
    }),
  ],
})
