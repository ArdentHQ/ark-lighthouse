import * as CheckboxPrimitive from "@radix-ui/react-checkbox"
import * as React from "react"

import CheckIcon from "@/../images/icons/checkbox-check.svg?react"

import { cn } from "@/lib/utils"

function Checkbox({
  className,
  ...props
}: React.ComponentProps<typeof CheckboxPrimitive.Root>) {
  return (
    <CheckboxPrimitive.Root
      data-slot="checkbox"
      className={cn(
        "peer size-5 shrink-0 cursor-pointer rounded border border-gray-400 bg-white text-white transition-default outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50 data-[state=checked]:border-blue-600 data-[state=checked]:bg-blue-600 aria-invalid:border-red-400 dark:border-dark-500 dark:bg-dark-900 dark:data-[state=checked]:border-dark-blue-500 dark:data-[state=checked]:bg-dark-blue-500 disabled:cursor-not-allowed disabled:opacity-50",
        className
      )}
      {...props}
    >
      <CheckboxPrimitive.Indicator
        data-slot="checkbox-indicator"
        className="flex items-center justify-center text-current transition-none"
      >
        <CheckIcon />
      </CheckboxPrimitive.Indicator>
    </CheckboxPrimitive.Root>
  )
}

export { Checkbox }
