import { Slot } from "@radix-ui/react-slot"
import { cva, type VariantProps } from "class-variance-authority"
import * as React from "react"

import { cn } from "@/lib/utils"

const buttonVariants = cva(
  "inline-flex cursor-pointer items-center justify-center gap-2 whitespace-nowrap rounded text-sm leading-5 font-semibold transition-default disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-500 dark:disabled:border dark:disabled:border-dark-600 dark:disabled:bg-dark-800 dark:disabled:text-dark-500 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 [&_svg]:shrink-0 outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50 aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive",
  {
    variants: {
      variant: {
        default:
          "bg-blue-600 text-white hover:bg-blue-700 dark:bg-dark-blue-500 dark:hover:bg-dark-blue-600",
        destructive:
          "bg-red-400 text-white hover:bg-red-600 focus-visible:ring-red-400/50",
        outline:
          "border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 hover:text-gray-900 dark:border-dark-700 dark:bg-dark-900 dark:text-dark-200 dark:hover:bg-dark-800 dark:hover:text-dark-50",
        secondary:
          "bg-blue-100 text-blue-600 hover:bg-blue-700 hover:text-white dark:border dark:border-dark-600 dark:bg-dark-800 dark:text-dark-50 dark:hover:border-dark-blue-600 dark:hover:bg-dark-blue-600 dark:hover:text-white",
        ghost:
          "text-gray-700 hover:bg-gray-100 hover:text-gray-900 dark:text-dark-200 dark:hover:bg-dark-800 dark:hover:text-dark-50",
        link: "text-blue-600 hover:bg-blue-200 hover:text-blue-700 dark:text-dark-blue-400 dark:hover:bg-dark-blue-800 dark:hover:text-dark-blue-300 dark:disabled:border-0 dark:disabled:bg-transparent",
        primary:
          "cursor-pointer rounded bg-blue-600 font-semibold text-white shadow-none transition-default hover:bg-blue-700 disabled:pointer-events-auto disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-500 disabled:opacity-100 dark:bg-dark-blue-500 dark:hover:bg-dark-blue-600 dark:disabled:bg-dark-800 dark:disabled:text-dark-500 dark:disabled:ring-1 dark:disabled:ring-dark-600 dark:disabled:ring-inset",
      },
      size: {
        default: "h-9 px-3 py-2",
        sm: "h-6 px-2 py-0.5",
        icon: "size-9",
      },
    },
    compoundVariants: [
      {
        variant: "link",
        size: "default",
        className: "h-6 px-2 py-0.5",
      },
    ],
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  }
)

function Button({
  className,
  variant,
  size,
  asChild = false,
  ...props
}: React.ComponentProps<"button"> &
  VariantProps<typeof buttonVariants> & {
    asChild?: boolean
  }) {
  const Comp = asChild ? Slot : "button"

  return (
    <Comp
      data-slot="button"
      className={cn(buttonVariants({ variant, size, className }))}
      {...props}
    />
  )
}

export { Button, buttonVariants }
