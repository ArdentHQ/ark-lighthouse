import * as TooltipPrimitive from "@radix-ui/react-tooltip"
import * as React from "react"

import HintArrowIcon from "@/../images/icons/hint-arrow.svg?react"
import { cn } from "@/lib/utils"

function TooltipProvider({
  delayDuration = 0,
  ...props
}: React.ComponentProps<typeof TooltipPrimitive.Provider>) {
  return (
    <TooltipPrimitive.Provider
      data-slot="tooltip-provider"
      delayDuration={delayDuration}
      {...props}
    />
  )
}

type TooltipContextValue = {
  onTriggerPress: () => void
}

const TooltipContext = React.createContext<TooltipContextValue | null>(null)

/**
 * Radix closes a tooltip when its trigger is pressed, and touch devices have
 * no hover to bring it back. Pressing the trigger opens the tooltip instead,
 * ignoring the close requests Radix sends for that same press.
 */
function Tooltip({
  open: openProp,
  defaultOpen = false,
  onOpenChange,
  ...props
}: React.ComponentProps<typeof TooltipPrimitive.Root>) {
  const [uncontrolledOpen, setUncontrolledOpen] = React.useState(defaultOpen)
  const isTriggerPressedRef = React.useRef(false)
  const triggerPressTimeoutRef = React.useRef<ReturnType<typeof setTimeout>>(undefined)

  React.useEffect(() => () => clearTimeout(triggerPressTimeoutRef.current), [])

  const handleOpenChange = (nextOpen: boolean) => {
    if (!nextOpen && isTriggerPressedRef.current) {
      return
    }

    setUncontrolledOpen(nextOpen)
    onOpenChange?.(nextOpen)
  }

  const handleTriggerPress = () => {
    isTriggerPressedRef.current = true
    clearTimeout(triggerPressTimeoutRef.current)
    triggerPressTimeoutRef.current = setTimeout(() => {
      isTriggerPressedRef.current = false
    })

    handleOpenChange(true)
  }

  return (
    <TooltipContext value={{ onTriggerPress: handleTriggerPress }}>
      <TooltipPrimitive.Root
        data-slot="tooltip"
        open={openProp ?? uncontrolledOpen}
        onOpenChange={handleOpenChange}
        {...props}
      />
    </TooltipContext>
  )
}

function TooltipTrigger({
  onPointerDown,
  onClick,
  ...props
}: React.ComponentProps<typeof TooltipPrimitive.Trigger>) {
  const context = React.useContext(TooltipContext)

  return (
    <TooltipPrimitive.Trigger
      data-slot="tooltip-trigger"
      onPointerDown={(event) => {
        onPointerDown?.(event)
        context?.onTriggerPress()
      }}
      onClick={(event) => {
        onClick?.(event)
        context?.onTriggerPress()
      }}
      {...props}
    />
  )
}

function TooltipContent({
  className,
  sideOffset = 4,
  children,
  ...props
}: React.ComponentProps<typeof TooltipPrimitive.Content>) {
  return (
    <TooltipPrimitive.Portal>
      <TooltipPrimitive.Content
        data-slot="tooltip-content"
        sideOffset={sideOffset}
        className={cn(
          "bg-gray-900 text-gray-50 dark:bg-dark-700 dark:text-dark-50 animate-in fade-in-0 zoom-in-95 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=closed]:zoom-out-95 data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2 z-50 max-w-64 rounded-[5px] px-3 py-1 text-xs leading-4 font-normal",
          className
        )}
        {...props}
      >
        {children}
        <TooltipPrimitive.Arrow asChild width={10} height={6}>
          <span className="-mt-px flex text-gray-900 dark:text-dark-700">
            <HintArrowIcon />
          </span>
        </TooltipPrimitive.Arrow>
      </TooltipPrimitive.Content>
    </TooltipPrimitive.Portal>
  )
}

export { Tooltip, TooltipTrigger, TooltipContent, TooltipProvider }
