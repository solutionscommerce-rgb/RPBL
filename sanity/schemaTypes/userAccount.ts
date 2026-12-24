import { defineType, defineField } from 'sanity'
import { UsersIcon } from '@sanity/icons/Users'

export const userAccount = defineType({
  name: 'userAccount',
  title: 'User Account & Role',
  type: 'document',
  icon: UsersIcon,
  fields: [
    defineField({ name: 'email', title: 'Email Address', type: 'string', validation: (r) => r.required().email() }),
    defineField({ name: 'displayName', title: 'Display Name', type: 'string' }),
    defineField({
      name: 'role',
      title: 'Access Role',
      type: 'string',
      options: {
        list: [
          { title: 'Owner (Full Admin)', value: 'owner' },
          { title: 'Editor (Content & Directory)', value: 'editor' },
          { title: 'Reviewer (Medical Verification)', value: 'reviewer' },
          { title: 'Support (Contact Queue)', value: 'support' },
          { title: 'Member (Standard User)', value: 'member' },
        ],
      },
      initialValue: 'member',
      validation: (r) => r.required(),
    }),
    defineField({
      name: 'status',
      title: 'Account Status',
      type: 'string',
      options: { list: ['active', 'suspended'] },
      initialValue: 'active',
      validation: (r) => r.required(),
    }),
    defineField({ name: 'communityOptIn', title: 'Public Community Visibility Opt-In', type: 'boolean', initialValue: false }),
    defineField({ name: 'passwordHash', title: 'Password Hash (Managed by API)', type: 'string', readOnly: true, hidden: true }),
    defineField({ name: 'createdAt', title: 'Created At', type: 'datetime', readOnly: true }),
    defineField({ name: 'lastLoginAt', title: 'Last Login At', type: 'datetime', readOnly: true }),
  ],
  preview: {
    select: { title: 'email', subtitle: 'role', status: 'status' },
    prepare({ title, subtitle, status }) {
      return { title, subtitle: `${subtitle || 'member'} • ${status || 'active'}` }
    },
  },
})
